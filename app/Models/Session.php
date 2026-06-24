<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class Session extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $appends = ['remaining_seconds'];

    public static function isActiveForGroup($group): bool
    {
        $session = Session::query()
            ->where('group', $group)
            ->where('status', '!=', 'ended')
            ->get();

        return $session->isNotEmpty() && ! $session->first()->checkIfEnded();
    }

    public function checkIfEnded()
    {
        if ($this->status == 'active' && Carbon::parse($this->start_date)->diffInMinutes(now()) >= $this->duration) {
            $this->update([
                'status' => 'ended',
                'end_date' => now(),
            ]);

            return true;
        }

        return false;
    }

    public function newPages()
    {
        return QuranRecord::query()
            ->whereIn('student_id', $this->students)
            ->whereDate('date', Carbon::parse($this->start_date)->toDateString())
            ->whereBetween('updated_at', [$this->start_date, Carbon::parse($this->start_date)->addMinutes($this->duration)->toDateTimeString()])
            ->where('status', 'accepted')
            ->sum('new_pages');
    }

    public function topNew()
    {
        return QuranRecord::query()
            ->whereIn('student_id', $this->students)
            ->whereDate('date', Carbon::parse($this->start_date)->toDateString())
            ->whereBetween('updated_at', [$this->start_date, Carbon::parse($this->start_date)->addMinutes($this->duration)->toDateTimeString()])
            ->where('status', 'accepted')
            ->groupBy('student_id')
            ->selectRaw(DB::raw('sum(new_pages) as new_pages, sum(old_pages) as old_pages, sum(points) as points, student_id'))
            ->with(['student' => function ($query): void {
                $query->select('id', 'name', 'on_ijaza');
            }])
            ->orderBy('points', 'desc')
            ->orderBy('new_pages', 'desc')
            ->get()
            ->where('student.on_ijaza', false)
            ->makeHidden(['student_id', 'reciter_name'])
            ->flatten();
    }

    public function topNewIjaza()
    {
        return QuranRecord::query()
            ->whereIn('student_id', $this->students)
            ->whereDate('date', Carbon::parse($this->start_date)->toDateString())
            ->whereBetween('updated_at', [$this->start_date, Carbon::parse($this->start_date)->addMinutes($this->duration)->toDateTimeString()])
            ->where('status', 'accepted')
            ->groupBy('student_id')
            ->selectRaw(DB::raw('sum(new_pages) as new_pages, sum(old_pages) as old_pages, sum(points) as points, student_id'))
            ->with(['student' => function ($query): void {
                $query->select('id', 'name', 'on_ijaza');
            }])
            ->orderBy('points', 'desc')
            ->orderBy('new_pages', 'desc')
            ->get()
            ->where('student.on_ijaza', true)
            ->makeHidden(['student_id', 'reciter_name'])
            ->flatten();
    }

    public function repeatPages()
    {
        return RepeatRecord::query()
            ->join('repeats', 'repeats.id', '=', 'repeat_records.repeat_id')
            ->join('quran_surahs', 'quran_surahs.name', '=', 'repeats.name')
            ->whereIn('repeats.student_id', $this->students)
            ->whereDate('date', Carbon::parse($this->start_date)->toDateString())
            ->whereBetween('repeat_records.updated_at', [$this->start_date, Carbon::parse($this->start_date)->addMinutes($this->duration)->toDateTimeString()])
            ->when(Group::query()->firstWhere('name', $this->group)->seventh_enabled, function ($query): void {
                $query->where('total', '>', 7);
            })
            ->where('repeat_records.status', 'accepted')
            ->sum(DB::raw('pages * repeat_records.repeats'));
    }

    public function topRepeat()
    {
        return RepeatRecord::query()
            ->join('repeats', 'repeats.id', '=', 'repeat_records.repeat_id')
            ->join('quran_surahs', 'quran_surahs.name', '=', 'repeats.name')
            ->whereIn('repeats.student_id', $this->students)
            ->whereDate('date', Carbon::parse($this->start_date)->toDateString())
            ->whereBetween('repeat_records.updated_at', [$this->start_date, Carbon::parse($this->start_date)->addMinutes($this->duration)->toDateTimeString()])
            ->when(Group::query()->firstWhere('name', $this->group)->seventh_enabled, function ($query): void {
                $query->where('total', '>', 7);
            })
            ->where('repeat_records.status', 'accepted')
            ->groupBy('repeats.student_id')
            ->selectRaw(DB::raw('sum(pages * repeat_records.repeats) as total_pages, repeats.student_id'))
            ->with(['student' => function ($query): void {
                $query->select('id', 'name');
            }])
            ->orderBy('total_pages', 'desc')
            ->get()
            ->makeHidden(['student_id', 'reciter_name']);
    }

    public function seventhCorner()
    {
        if (! (Group::query()->firstWhere('name', $this->group)->seventh_enabled)) {
            return 0;
        }

        return RepeatRecord::query()
            ->join('repeats', 'repeats.id', '=', 'repeat_records.repeat_id')
            ->join('quran_surahs', 'quran_surahs.name', '=', 'repeats.name')
            ->whereIn('repeats.student_id', $this->students)
            ->whereDate('date', Carbon::parse($this->start_date)->toDateString())
            ->whereBetween('repeat_records.updated_at', [$this->start_date, Carbon::parse($this->start_date)->addMinutes($this->duration)->toDateTimeString()])
            ->where('total', '<=', 7)
            ->where('repeat_records.status', 'accepted')
            ->sum(DB::raw('pages * repeat_records.repeats'));
    }

    public function topSeventhCorner()
    {
        if (! (Group::query()->firstWhere('name', $this->group)->seventh_enabled)) {
            return [];
        }

        return RepeatRecord::query()
            ->join('repeats', 'repeats.id', '=', 'repeat_records.repeat_id')
            ->join('quran_surahs', 'quran_surahs.name', '=', 'repeats.name')
            ->whereIn('repeats.student_id', $this->students)
            ->whereDate('date', Carbon::parse($this->start_date)->toDateString())
            ->whereBetween('repeat_records.updated_at', [$this->start_date, Carbon::parse($this->start_date)->addMinutes($this->duration)->toDateTimeString()])
            ->where('total', '<=', 7)
            ->where('repeat_records.status', 'accepted')
            ->groupBy('repeats.student_id', 'repeats.name', 'quran_surahs.pages')
            ->selectRaw(DB::raw('sum(pages * repeat_records.repeats) as total_pages, repeats.student_id, repeats.name as surah_name, quran_surahs.pages as surah_pages'))
            ->with(['student' => function ($query): void {
                $query->select('id', 'name');
            }])
            ->orderBy('total_pages', 'desc')
            ->get()
            ->makeHidden(['student_id', 'reciter_name']);
    }

    public function zero()
    {
        return Student::query()
            ->selectRaw(DB::raw('students.id, students.name'))
            ->leftJoin('quran_records', function (JoinClause $join): void {
                $join->on('quran_records.student_id', '=', 'students.id');
                $join->whereDate('quran_records.date', Carbon::parse($this->start_date)->toDateString());
                $join->whereBetween('quran_records.updated_at', [$this->start_date, Carbon::parse($this->start_date)->addMinutes($this->duration)->toDateTimeString()]);
                $join->where('quran_records.status', 'accepted');
            })
            ->leftJoin('repeats', function (JoinClause $join): void {
                $join->on('repeats.student_id', '=', 'students.id');
            })
            ->leftJoin('repeat_records', function (JoinClause $join): void {
                $join->on('repeat_records.repeat_id', '=', 'repeats.id');
                $join->whereDate('repeat_records.date', Carbon::parse($this->start_date)->toDateString());
                $join->whereBetween('repeat_records.updated_at', [$this->start_date, Carbon::parse($this->start_date)->addMinutes($this->duration)->toDateTimeString()]);
                $join->where('repeat_records.status', 'accepted');
            })
            ->whereIn('students.id', $this->students)
            ->groupBy('students.id', 'students.name')
            ->havingRaw('sum(new_pages) is null')
            ->havingRaw('sum(old_pages) is null')
            ->havingRaw('count(repeat_records.name) = 0')
            ->get();
    }

    public function logs()
    {
        return [
            'hifz' => QuranRecord::query()
                ->whereIn('student_id', $this->students)
                ->whereDate('date', Carbon::parse($this->start_date)->toDateString())
                ->whereBetween('updated_at', [$this->start_date, Carbon::parse($this->start_date)->addMinutes($this->duration)->toDateTimeString()])
                ->where('status', 'accepted')
                ->with(['student' => function ($query): void {
                    $query->select('name', 'id');
                }])
                ->orderBy('updated_at', 'desc')
                ->get(),
            'repeats' => RepeatRecord::query()
                ->join('repeats', 'repeats.id', '=', 'repeat_records.repeat_id')
                ->join('quran_surahs', 'quran_surahs.name', '=', 'repeats.name')
                ->whereIn('repeats.student_id', $this->students)
                ->whereDate('date', Carbon::parse($this->start_date)->toDateString())
                ->whereBetween('repeat_records.updated_at', [$this->start_date, Carbon::parse($this->start_date)->addMinutes($this->duration)->toDateTimeString()])
                ->where('repeat_records.status', 'accepted')
                ->with(['student' => function ($query): void {
                    $query->select('name', 'id');
                }])
                ->select('repeat_records.*', 'repeats.student_id', 'quran_surahs.pages')
                ->orderBy('repeat_records.updated_at', 'desc')
                ->get(),
        ];
    }

    protected function students(): Attribute
    {
        return Attribute::make(get: fn ($students) => json_decode((string) $students), set: fn ($students) => ['students' => json_encode($students, true)]);
    }

    protected function remainingSeconds(): Attribute
    {
        return Attribute::make(get: fn () => match ($this->status) {
            'active' => max(0, now()
                ->diffInSeconds(Carbon::parse($this->start_date)->addMinutes($this->duration), false)),
            'paused' => max(0, Carbon::parse($this->end_date)
                ->diffInSeconds(Carbon::parse($this->start_date)->addMinutes($this->duration), false)),
            default => 0,
        });
    }
}
