<?php

namespace App\Services;

use App\Events\AddRecord;
use App\Events\UpdateRecord;
use App\Models\QuranRecord;
use App\Models\Record;
use App\Models\Student;
use Carbon\Carbon;

class QuranRecordService
{
    public function create($request)
    {
        $createdRecords = [];
        for ($i = 0; $i < count($request); $i++) {
            $requestItem = $request[$i];

            // ignore empty records
            if (empty(array_filter($requestItem))) {
                continue;
            }

            // Calculate both coins and XP separately
            $calculations = $this->calculatePoints($requestItem);
            $record = Record::create([
                'student_id' => $requestItem['student_id'],
                'points' => $calculations['coins'],
                'xp_points' => $calculations['xp'],
                'category' => 'quran',
                'date' => new Carbon($requestItem['date']),
            ]);

            $requestItem['new_pages'] ??= 0;
            $requestItem['old_pages'] ??= 0;
            $requestItem['points'] = $calculations['coins'];
            $requestItem['record_id'] = $record->id;
            $requestItem['reciter_id'] = array_key_exists('reciter_id', $requestItem) ? $requestItem['reciter_id'] : auth()->user()->id;
            $quranRecord = QuranRecord::create($requestItem);
            // push the created record to the group
            array_push($createdRecords, $quranRecord);
            $student = Student::find($quranRecord->student_id);
            event(new AddRecord($student->group, $quranRecord->date, [
                'student_id' => $student->id,
                'student_name' => $student->name,
                'type' => 'hifz',
                'record' => $quranRecord,
            ]));
        }

        return $createdRecords;
    }

    // get array of quran record by [ids]
    public function getQuranRecordsByIds($ids)
    {
        return QuranRecord::query()->whereIn('id', $ids)->get();
    }

    public function update($quranRecord, $updateBody)
    {
        if (is_int($quranRecord)) {
            $quranRecord = QuranRecord::query()->find($quranRecord);
        }
        $updateBody['new_pages'] ??= 0;
        $updateBody['old_pages'] ??= 0;
        $record = Record::find($quranRecord->record_id);

        // Calculate both coins and XP separately
        $calculations = $this->calculatePoints($updateBody);
        $updateBody['points'] = $calculations['coins'];

        $record->update([
            'points' => $calculations['coins'],
            'xp_points' => $calculations['xp'],
            'student_id' => $quranRecord->student_id,
        ]);

        $quranRecord->update($updateBody);

        $student = Student::find($quranRecord->student_id);
        event(new UpdateRecord($student->group, $quranRecord->date));
    }

    // update draft record
    public function updateDraft($oldRecord, $updateBody)
    {
        // check if the record is not accepted
        if ($updateBody['status'] != 'accepted') {
            return response('Cannot update unaccepted record', 400);
        }
        // check old_pages and new_pages differences between the old and new record
        $oldPagesDiff = $oldRecord->old_pages - $updateBody['old_pages'];
        $newPagesDiff = $oldRecord->new_pages - $updateBody['new_pages'];
        // register the difference as a new declined home hifz record
        if ($newPagesDiff > 0 || $oldPagesDiff > 0) {
            $this->create([[
                'student_id' => $oldRecord->student_id,
                'new_pages' => max($newPagesDiff, 0),
                'old_pages' => max($oldPagesDiff, 0),
                'reciter_id' => $oldRecord->reciter_id,
                'name' => $oldRecord->name,
                'details' => $oldRecord->details,
                'status' => 'declined',
                'type' => 'home',
                'date' => $oldRecord->date,
            ]]);
        }
        // update the old record
        $this->update($oldRecord, $updateBody);

        return response('success', 200);
    }

    /**
     * Calculate points for a Quran record
     * Returns both coins and XP separately using config values
     *
     * @param  array  $request  The request data containing new_pages, old_pages, and status
     * @return array ['coins' => int, 'xp' => int]
     */
    public function calculatePoints($request)
    {
        if (isset($request['status']) && $request['status'] != 'accepted') {
            return ['coins' => 0, 'xp' => 0];
        }

        $newPages = $request['new_pages'] ?? 0;
        $oldPages = $request['old_pages'] ?? 0;

        // Calculate coins using coins config
        $coins = 0;
        $coins += $newPages * config('reward.coins.new');
        $coins += $oldPages * config('reward.coins.old');

        // Calculate XP using xp config
        $xp = 0;
        $xp += $newPages * config('reward.xp.new');
        $xp += $oldPages * config('reward.xp.old');

        return [
            'coins' => $coins,
            'xp' => $xp,
        ];
    }

    /**
     * Legacy method for backward compatibility
     *
     * @deprecated Use calculatePoints() instead
     */
    public function calculateSinglePoints($request)
    {
        $calculations = $this->calculatePoints($request);

        return $calculations['coins'];
    }

    public function delete($quranRecord)
    {
        if (is_int($quranRecord)) {
            $quranRecord = QuranRecord::query()->find($quranRecord);
        }
        $record = Record::find($quranRecord->record_id);
        $quranRecord->delete();
        $record->delete();

        $student = Student::query()->find($quranRecord->student_id);
        event(new UpdateRecord($student->group, $quranRecord->date));
    }

    public function bulkDelete($ids)
    {
        Record::destroy($ids);
        QuranRecord::destroy($ids);
    }
}
