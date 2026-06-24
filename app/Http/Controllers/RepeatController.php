<?php

namespace App\Http\Controllers;

use App\Models\RepeatRecord;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RepeatController extends Controller
{
    public function index(Request $request)
    {
        $group = $request->group;
        $from = $request->from;
        $to = $request->to;
        $returnPagesCount = $request->returnPagesCount === 'true';

        $studentsQuery = Student::query()->where('idle', false);
        if (isset($group)) {
            $studentsQuery->where('group', $group);
        }
        $students = $studentsQuery->get();

        $repeats = RepeatRecord::query()
            ->join('repeats', 'repeats.id', '=', 'repeat_records.repeat_id')
            ->join('quran_surahs', 'quran_surahs.name', '=', 'repeats.name')
            ->whereIn('repeats.student_id', $students->pluck('id'))
            ->where('repeats.status', 'ACTIVE')
            ->when($from && $to, function ($query) use ($from, $to): void {
                $query->whereBetween('repeat_records.date', [$from, $to]);
            })
            ->where('repeat_records.total', '>', 7)
            ->where('repeat_records.status', 'accepted')
            ->groupBy('repeats.student_id')
            ->selectRaw(DB::raw('sum(quran_surahs.pages * repeat_records.repeats) as total_pages, repeats.student_id'))
            ->get()
            ->makeHidden(['student_id', 'reciter_name']);

        $seventh = RepeatRecord::query()
            ->join('repeats', 'repeats.id', '=', 'repeat_records.repeat_id')
            ->join('quran_surahs', 'quran_surahs.name', '=', 'repeats.name')
            ->whereIn('repeats.student_id', $students->pluck('id'))
            ->where('repeats.status', 'ACTIVE')
            ->when($from && $to, function ($query) use ($from, $to): void {
                $query->whereBetween('repeat_records.date', [$from, $to]);
            })
            ->where('repeat_records.total', '<=', 7)
            ->where('repeat_records.status', 'accepted')
            ->groupBy('repeats.student_id')
            ->selectRaw(DB::raw('sum(quran_surahs.pages * repeat_records.repeats) as total_pages, repeats.student_id'))
            ->get()
            ->makeHidden(['student_id', 'reciter_name']);

        $onlineCount = RepeatRecord::query()
            ->join('repeats', 'repeats.id', '=', 'repeat_records.repeat_id')
            ->whereIn('repeats.student_id', $students->pluck('id'))
            ->where('repeats.status', 'ACTIVE')
            ->when($from && $to, function ($query) use ($from, $to): void {
                $query->whereBetween('repeat_records.date', [$from, $to]);
            })
            ->where('repeat_records.method', 'o')
            ->groupBy('repeats.student_id', 'repeat_records.date')
            ->selectRaw(DB::raw('repeats.student_id, repeat_records.date'))
            ->get()
            ->makeHidden(['student_id', 'reciter_name']);

        foreach ($students as $std) {
            $std['repeats'] = optional($repeats->where('student_id', $std->id)->first())->total_pages ?? 0;
            $std['seventh'] = optional($seventh->where('student_id', $std->id)->first())->total_pages ?? 0;
            $std['online_count'] = $onlineCount->where('student_id', $std->id)->count();
            $std['total_repeats'] = $std->repeatPagesCount();
            $std['repeat_cards'] = $std->repeatCards($returnPagesCount);
        }

        return $students;
    }

    public function repeatList(Student $student)
    {
        return response($student['repeats'] = $student->repeatsWithColors(), 200);
    }
}
