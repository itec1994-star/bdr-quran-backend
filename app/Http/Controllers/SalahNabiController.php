<?php

namespace App\Http\Controllers;

use App\Models\SalahNabi;
use App\Models\SilaProgram;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalahNabiController extends Controller
{
    public function index(Request $request)
    {
        $group = $request->group;
        $from = $request->from;
        $to = $request->to;

        $students = Student::query()
            ->where('idle', false)
            ->when($group, function (Builder $query) use ($group): void {
                $query->where('group', $group);
            })
            ->get();

        $normalSum = SalahNabi::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->where('date', '>', '2024-09-01')
            ->when($from && $to, function (Builder $query) use ($from, $to): void {
                $query->whereBetween('date', [$from, $to]);
            })
            ->whereNull('form')
            ->groupBy('student_id')
            ->select('student_id', DB::raw('sum(quantity) as sum'))
            ->get();

        $formedSum = SalahNabi::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->where('date', '>', '2024-09-01')
            ->when($from && $to, function (Builder $query) use ($from, $to): void {
                $query->whereBetween('date', [$from, $to]);
            })
            ->whereNotNull('form')
            ->groupBy('student_id')
            ->select('student_id', DB::raw('sum(quantity) as sum'))
            ->get();

        $studentsWithSum = $students->map(function ($student) use ($normalSum, $formedSum) {
            $student['normal_sum'] = $normalSum->firstWhere('student_id', $student->id)['sum'] ?? 0;
            $student['formed_sum'] = $formedSum->firstWhere('student_id', $student->id)['sum'] ?? 0;

            return $student;
        });

        return response()->json($studentsWithSum);
    }

    public function store(Request $request)
    {
        $fields = $request->validate([
            'quantity' => 'required|integer|min:1',
            'date' => 'required|date',
            'student_id' => 'required|integer',
            'form' => 'nullable|string|min:2',
        ]);

        Student::query()->find($request->student_id)->salahNabis()->create($fields);

        return response(true, 200);
    }

    public function show(Request $request, int $id)
    {
        $student = Student::query()->find($id);
        $records = (fn () => $student->salahNabis()->whereDate('date', '>', '2024-09-01'));
        $data = [
            'normal' => $records()->whereNull('form')->sum('quantity'),
            'formed' => $records()->whereNotNull('form')->sum('quantity'),
            'formed_details' => $records()->selectRaw('form, sum(quantity) as quantity')->groupBy('form')->havingRaw('form is not null')->get(),
            'list' => $records()->orderByDesc('date')->get(),
        ];

        return response()->json($data);
    }

    public function update(Request $request, SalahNabi $salahNabi)
    {
        $fields = $request->validate([
            'quantity' => 'required|integer|min:1',
            'date' => 'required|date',
            'form' => 'nullable|string',
        ]);

        $salahNabi->update($fields);

        return response(true, 200);
    }

    public function destroy(SalahNabi $salahNabi)
    {
        $salahNabi->delete();

        return response(true, 200);
    }

    public function sumByGroups(Request $request)
    {
        return DB::select(
            'select g.name, ' .
            '(select sum(quantity) from salah_nabis where date > "2024-09-01" and form is null and student_id in (select id from students where `group` = g.name)) as `sum`, ' .
            '(select sum(quantity) from salah_nabis where date > "2024-09-01" and form is not null and student_id in (select id from students where `group` = g.name)) as `formed_sum` ' .
            'from `groups` g'
        );
    }

    public function greenHearts(Request $request)
    {
        $group = $request->group;
        $from = $request->from;
        $to = $request->to;

        $students = Student::query()
            ->where('idle', false)
            ->when($group, function (Builder $query) use ($group): void {
                $query->where('group', $group);
            })
            ->get();

        $salahNabi = SalahNabi::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->where('date', '>', '2024-09-01')
            ->when($from && $to, function (Builder $query) use ($from, $to): void {
                $query->whereBetween('date', [$from, $to]);
            })
            ->groupBy('student_id')
            ->select('student_id', DB::raw('sum(quantity) as sum'))
            ->get();

        $silaPrograms = SilaProgram::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->where('date', '>', '2024-09-01')
            ->when($from && $to, function (Builder $query) use ($from, $to): void {
                $query->whereBetween('date', [$from, $to]);
            })
            ->groupBy('student_id')
            ->select('student_id', DB::raw('sum(points) as points'))
            ->get();

        $studentsWithHearts = $students->map(function ($student) use ($salahNabi, $silaPrograms) {
            $student['green_hearts'] = floor(($salahNabi->firstWhere('student_id', $student->id)['sum'] ?? 0) / 1000
                + ($silaPrograms->firstWhere('student_id', $student->id)['points'] ?? 0) / 20);

            return $student;
        });

        return response()->json($studentsWithHearts->sortByDesc('green_hearts')->values());
    }
}
