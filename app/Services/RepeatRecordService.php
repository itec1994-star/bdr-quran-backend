<?php

namespace App\Services;

use App\Events\AddRecord;
use App\Events\UpdateRecord;
use App\Models\QuranSurah;
use App\Models\Record;
use App\Models\Repeat;
use App\Models\RepeatRecord;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RepeatRecordService
{
    public function create($repeats, $student_id)
    {
        return DB::transaction(function () use ($repeats, $student_id) {
            return $this->processCreate($repeats, $student_id);
        });
    }

    // get array of repeats by [ids]
    public function getRepeatRecordsByIds($ids)
    {
        return RepeatRecord::query()
            ->whereIn('id', $ids)
            ->get();
    }

    public function update(RepeatRecord $repeatRecord, $request)
    {
        $repeat = Repeat::find($request['repeat_id']);

        $repeatDiff = $request['repeats'] - $repeatRecord->repeats;
        $status = $request['status'] ?? 'accepted';

        $addedRepeats = 0;
        if ($repeatRecord->status != 'accepted' && $status == 'accepted') {
            $addedRepeats = $request['repeats'];
            $repeat->repeats += $addedRepeats;
            $repeat->points += $addedRepeats * $repeat->pages() * config('reward.coins.repeat');

            $newDate = new Carbon($request['date']);
            if ($newDate->gt($repeat->last_repeat)) {
                $repeat->last_repeat = $newDate;
            }

            Record::addByRepeat($repeat, $addedRepeats, $repeatRecord->id);
        } elseif ($status == 'accepted') {
            $addedRepeats = $repeatDiff;
            $repeat->repeats += $addedRepeats;
            $repeat->points += $addedRepeats * $repeat->pages() * config('reward.coins.repeat');

            $oldDate = new Carbon($repeatRecord->date);
            $newDate = new Carbon($request['date']);
            if ($newDate->gt($repeat->last_repeat)
                || ($oldDate->eq($repeat->last_repeat) &&
                    $newDate->lt($repeat->last_repeat) &&
                    RepeatRecord::query()
                        ->where('repeat_id', $repeat->id)
                        ->where('date', $oldDate)->count() == 1)
            ) {
                $repeat->last_repeat = $newDate;
            }

            if ($addedRepeats > 0) {
                Record::addByRepeat($repeat, $addedRepeats, $repeatRecord->id);
            } elseif ($addedRepeats < 0) {
                // Delete linked records and re-add with correct capped amount.
                // Reset capping state so addByRepeat recalculates the split
                // based on this RepeatRecord's position within the total.
                $this->softDeleteLinkedRecords($repeatRecord->id, $repeat->student_id);
                if ($request['repeats'] > 0) {
                    $repeat->limit_base_count = null;
                    $repeat->limit_started_at = null;
                    Record::addByRepeat($repeat, $request['repeats'], $repeatRecord->id);
                }
            }
        } elseif ($repeatRecord->status == 'accepted') {
            $addedRepeats = -$request['repeats'];
            $repeat->repeats += $addedRepeats;
            $repeat->points += $addedRepeats * $repeat->pages() * config('reward.coins.repeat');

            $oldDate = new Carbon($repeatRecord->date);
            if ($oldDate->eq($repeat->last_repeat)) {
                $latest = RepeatRecord::query()
                    ->where('repeat_id', $repeat->id)
                    ->where('status', 'accepted')
                    ->orderBy('date', 'desc')
                    ->get();
                if ($latest->count() > 1) {
                    $repeat->last_repeat = $latest[1]->date;
                }
            }

            // Full reversal: delete linked records instead of creating full-rate negative
            $this->softDeleteLinkedRecords($repeatRecord->id, $repeat->student_id);
        }

        $repeat->save(['edit' => true]);

        $repeatRecord->update([
            'repeats' => $request['repeats'],
            'mark' => $request['mark'],
            'notes' => $request['notes'],
            'date' => $request['date'],
            'method' => $request['method'],
            'total' => $repeatRecord->total + $repeatDiff,
            'reciter_id' => array_key_exists('reciter_id', $request) ? $request['reciter_id'] : $repeatRecord->reciter_id,
            'type' => $request['type'] ?? 'normal',
            'status' => $request['status'] ?? 'accepted',
        ]);
        $this->adjustState($repeat->id, $request['date'], $addedRepeats);

        $student = Student::find($repeat->student_id);
        event(new UpdateRecord($student->group, $repeatRecord->date));
    }

    public function delete($repeatRecord)
    {
        if (is_int($repeatRecord)) {
            $repeatRecord = RepeatRecord::query()->find($repeatRecord);
        }

        if ($repeatRecord->status != 'accepted') {
            $repeatRecord->delete();

            return;
        }
        $repeat = Repeat::find($repeatRecord->repeat_id);
        $repeatDiff = -1 * $repeatRecord->repeats;
        $removedDate = $repeatRecord->date;
        $repeatRecord->delete();

        // Find and soft-delete ALL Records linked to this RepeatRecord.
        // This reverses the exact awarded amounts (including capped values) instead of
        // always using the full rate, which would over-deduct for restricted repeats.
        $linkedRecords = Record::where('student_id', $repeat->student_id)
            ->where('category', 'quran')
            ->where('details', "repeat_record:{$repeatRecord->id}")
            ->whereNull('deleted_at')
            ->get();

        if ($linkedRecords->isNotEmpty()) {
            foreach ($linkedRecords as $record) {
                $record->delete();
            }
        } else {
            // Fallback for historical records without details linkage
            Record::addByRepeat($repeat, $repeatDiff);
        }

        $repeat->repeats += $repeatDiff;
        $repeat->points += $repeatDiff * $repeat->pages() * config('reward.coins.repeat');
        if ($repeat->last_repeat == $removedDate && $repeat->repeats > 0) {
            $repeat->last_repeat = RepeatRecord::query()
                ->where('repeat_id', $repeat->id)
                ->where('status', 'accepted')
                ->orderBy('date', 'desc')
                ->first()->date;
        }

        if ($repeat->repeats == 0) {
            $repeat->delete();
        } else {
            $repeat->save(['edit' => true]);
            $this->adjustState($repeat->id, $removedDate, $repeatDiff);
        }

        $student = Student::query()->find($repeat->student_id);
        event(new UpdateRecord($student->group, $repeatRecord->date));
    }

    public function bulkDelete(array $ids)
    {
        // ! TODO: THIS MUST BE DONE IN A BETTER WAY
        // LOOP OVER IDS
        $repeatRecords = RepeatRecord::query()->whereIn('id', $ids)->get();
        foreach ($repeatRecords as $repeatRecord) {
            $this->delete($repeatRecord);
        }
    }

    private function processCreate($repeats, $student_id)
    {
        $createdRecords = collect();
        // get student by id
        $student = Student::findOrFail($student_id);
        foreach ($repeats as $item) {
            if ($item['repeats'] == 0) {
                continue;
            }
            $item['type'] ??= 'normal';
            $item['status'] ??= 'accepted';

            $surahPagesCount = QuranSurah::getSurahPages($item['name']);
            // Calculate coins for the repeat (stored in Repeat model for tracking)
            $points = $surahPagesCount * $item['repeats'] * config('reward.coins.repeat');

            if ($item['id'] == -1) {
                $repeat = new Repeat;
                $repeat->student_id = $student->id;
                $repeat->name = $item['name'];
                $repeat->repeats = $item['repeats'];
                $repeat->last_repeat = $item['last_repeat'];
                $repeat->points = $points;

                $repeatRecord = $repeat->save([
                    'student_id' => $student->id,
                    'repeats' => $item['repeats'],
                    'mark' => $item['mark'] ?? null,
                    'notes' => $item['notes'] ?? null,
                    'method' => $item['method'] ?? null,
                    'reciter_id' => array_key_exists('reciter_id', $item) ? $item['reciter_id'] : auth()->user()->id,
                    'type' => $item['type'] ?? null,
                    'status' => $item['status'] ?? null,
                ]);
                if (($item['status'] ?? null) && $item['status'] == 'accepted') {
                    Record::addByRepeat($repeat, $repeat->repeats, $repeatRecord?->id);
                }
            } else {
                $repeat = Repeat::findOrFail($item['id']);
                $newDate = new Carbon($item['last_repeat']);

                if ($item['status'] == 'accepted') {
                    if (($repeat->status ?? 'ACTIVE') === 'FROZEN') {
                        $currentDay = $newDate->toDateString();
                        $existingDay = null;
                        if (! empty($repeat->revival_progress) && ! empty($repeat->last_repeat)) {
                            $existingDay = Carbon::parse($repeat->last_repeat)->toDateString();
                        }

                        $baseProgress = $existingDay && $existingDay !== $currentDay
                            ? 0
                            : (int) ($repeat->revival_progress ?? 0);

                        $revivalProgress = $baseProgress + (int) $item['repeats'];
                        $repeat->revival_progress = $revivalProgress;

                        if ($newDate->gte($repeat->last_repeat)) {
                            $repeat->last_repeat = $newDate;
                        }

                        if ($revivalProgress >= 3) {
                            $restoredReps = (int) ($repeat->saved_reps ?? 0);
                            $repeat->status = 'ACTIVE';
                            $repeat->frozen_at = null;
                            $repeat->saved_reps = null;
                            $repeat->revival_progress = null;
                            $repeat->repeats = $restoredReps + $revivalProgress;
                            $repeat->points = $repeat->repeats * $repeat->pages() * config('reward.coins.repeat');
                            $total = $repeat->repeats;

                            // Restore actual XP from linked records (same amount deducted during freeze)
                            // Restore XP for this revived repeat.
                            // Compare what records say vs what active repeats expect (after
                            // revival) — the deficit is what needs restoring. Works for both
                            // linked (new) and unlinked (old) records.
                            $student = Student::find($repeat->student_id);
                            if ($student) {
                                $recordsXp = (float) $student->records()
                                    ->whereNotIn('category', ['bonus', 'redemption', 'rank_improvement', 'rank_penalty'])
                                    ->sum('xp_points');

                                $expectedXp = (float) DB::table('repeats')
                                    ->join('quran_surahs', 'quran_surahs.name', '=', 'repeats.name')
                                    ->where('repeats.student_id', $repeat->student_id)
                                    ->where('repeats.status', 'ACTIVE')
                                    ->sum(DB::raw('repeats.repeats * quran_surahs.pages'));

                                $deficit = round($expectedXp - $recordsXp, 2);
                                if ($deficit > 0) {
                                    Record::create([
                                        'student_id' => $repeat->student_id,
                                        'points' => 0,
                                        'xp_points' => $deficit,
                                        'category' => 'quran',
                                        'date' => $newDate,
                                    ]);
                                }
                            }
                        } else {
                            $repeat->repeats = 0;
                            $total = $revivalProgress;
                        }
                    } else {
                        $repeat->repeats += $item['repeats'];
                        $repeat->points += $points;

                        if ($newDate->gte($repeat->last_repeat)) {
                            $total = $repeat->repeats;
                            $repeat->last_repeat = $newDate;
                        } else {
                            $lastRepeat = RepeatRecord::query()
                                ->where('repeat_id', $repeat->id)
                                ->where('date', '<', $newDate)
                                ->orderBy('date', 'desc')
                                ->first();
                            $total = ($lastRepeat->total ?? 0) + $item['repeats'];
                            $this->adjustState($repeat->id, $item['last_repeat'], $item['repeats']);
                        }
                    }
                }
                $repeatRecord = $repeat->save([
                    'student_id' => $student->id,
                    'repeats' => $item['repeats'],
                    'date' => $newDate,
                    'mark' => $item['mark'] ?? null,
                    'notes' => $item['notes'] ?? null,
                    'method' => $item['method'] ?? null,
                    'total' => $total ?? $repeat->repeats,
                    'reciter_id' => array_key_exists('reciter_id', $item) ? $item['reciter_id'] : auth()->user()->id,
                    'type' => $item['type'] ?? null,
                    'status' => $item['status'] ?? null,
                ]);
                if (($item['status'] ?? null) && $item['status'] == 'accepted') {
                    Record::addByRepeat($repeat, $item['repeats'], $repeatRecord?->id);
                }
            }

            $item['pages'] = $repeat->pages();
            $item['updated_at'] = $repeat->updated_at;
            event(new AddRecord($student->group, $item['last_repeat'], [
                'student_id' => $student->id,
                'student_name' => $student->name,
                'type' => 'repeat',
                'record' => $item,
            ]));
            // push repeat record to created records
            $createdRecords->push($repeatRecord);
        }

        return $createdRecords;
    }

    private function softDeleteLinkedRecords(int $repeatRecordId, int $studentId): void
    {
        $records = Record::where('student_id', $studentId)
            ->where('category', 'quran')
            ->where('details', "repeat_record:{$repeatRecordId}")
            ->whereNull('deleted_at')
            ->get();

        foreach ($records as $record) {
            $record->delete();
        }
    }

    private function adjustState($id, $date, $diff)
    {
        RepeatRecord::query()
            ->where('repeat_id', $id)
            ->where('date', '>', $date)
            ->update(['total' => DB::raw('total + ' . $diff)]);
    }
}
