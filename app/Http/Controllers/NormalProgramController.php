<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\NormalProgram;
use App\Models\Student;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NormalProgramController extends Controller
{
    public function index(Request $request)
    {
        $group = $request->group;
        $week = $request->week;
        $from = $request->from;
        $to = $request->to;

        if (isset($week) && isset($group)) {
            $startDay = Group::query()->firstWhere('name', $group)->start_day;
            [$from, $to] = $this->calculateFromToByWeek($startDay, $week);
        }

        $students = Student::query()->where('idle', false)
            ->when($group, function ($query, $group): void {
                $query->where('group', $group);
            })->get();

        $programs = NormalProgram::query()
            ->selectRaw('student_id, COUNT(*) as programs_count, AVG(points) AS points,' . $this->getProgramAttributesSelect())
            ->whereIn('student_id', $students->pluck('id'))
            ->when($from && $to, function ($query) use ($from, $to): void {
                $query->whereBetween('date', [$from, $to]);
            })
            ->groupBy('student_id')
            ->get();

        return response()->json([
            'from' => $from,
            'to' => $to,
            'students' => $students->map(function ($student) use ($programs) {
                $student['programs_result'] = $programs->firstWhere('student_id', $student->id);

                return $student;
            }),
        ]);
    }

    public function store(Request $request)
    {
        $fields = $this->validateProgram($request);

        /** @var Student $teacher */
        $teacher = auth()->user();
        $target = Student::query()->find($fields['student_id']);
        if (! teacher_can_add_to_student_group($teacher, $target)) {
            return response()->json([
                'message' => 'You are not allowed to add records for this student\'s group.',
            ], 403);
        }

        if (Student::query()->find($fields['student_id'])->normalPrograms()->where('date', $fields['date'])->exists()) {
            return response()->json(['message' => 'لديك برنامج آخر بنفس التاريخ'], 422);
        }
        $program = DB::transaction(function () use ($fields) {
            $program = NormalProgram::query()->create($fields);
            $program->calculatePoints();

            return $program;
        });

        return response()->json(['points' => $program->points]);
    }

    public function show(Request $request, NormalProgram $normalProgram)
    {
        return response()->json($normalProgram);
    }

    public function update(Request $request, NormalProgram $normalProgram)
    {
        $fields = $this->validateProgram($request);
        DB::transaction(function () use ($normalProgram, $fields): void {
            $normalProgram->update($fields);
            $normalProgram->calculatePoints();
        });

        return response()->json(['points' => $normalProgram->points]);
    }

    public function destroy(Request $request, NormalProgram $normalProgram)
    {
        $normalProgram->delete();

        return response(true, 200);
    }

    public function studentPrograms(Request $request, int $id)
    {
        $week = $request->week;
        $from = $request->from;
        $to = $request->to;

        $student = Student::query()->find($id);

        if (isset($week)) {
            $startDay = Group::query()->firstWhere('name', $student->group)->start_day;
            [$from, $to] = $this->calculateFromToByWeek($startDay, $week);
        }

        $programs = $student->normalPrograms();
        $filterByDate = function ($query) use ($from, $to): void {
            $query->whereBetween('date', [$from, $to]);
        };
        $programs->when($from && $to, $filterByDate);

        $stats = NormalProgram::query()
            ->selectRaw($this->getProgramAttributesSelect())
            ->when($from && $to, $filterByDate)
            ->where('student_id', $id)
            ->first();
        $previousAvg = null;
        if ($week !== null) {
            $previousWeek = DateTimeImmutable::createFromFormat('Y-m-d', $from);
            $previousFrom = $previousWeek->modify('-7 days')->format('Y-m-d');
            $previousTo = $previousWeek->modify('-1 days')->format('Y-m-d');
            $previousAvg = $student->normalPrograms()
                ->whereBetween('date', [$previousFrom, $previousTo])
                ->avg('points');
        }
        $data = [
            'from' => $from,
            'to' => $to,
            'average' => round($programs->average('points')),
            'previous_week_avg' => $previousAvg !== null ? round($previousAvg) : null,
            'count' => $programs->count(),
            'stats' => $stats,
            'list' => $programs->get(),
        ];

        return response()->json($data);
    }

    private function validateProgram(Request $request)
    {
        return $request->validate([
            'student_id' => 'required|integer',
            'date' => 'required|date',
            'faraed' => 'required|integer',
            'sunan' => 'required|integer',
            'tahajud' => 'required|numeric',
            'duha' => 'required|boolean',
            'awabeen' => 'required|boolean',
            'witr' => 'required|boolean',
            'qiam' => 'required|numeric',
            'mokoth' => 'required|numeric',
            'bakarah' => 'required|boolean',
            'anaam' => 'required|boolean',
            'siam' => 'required|boolean',
            'awrad' => 'required|numeric',
            'hifz' => 'required|numeric',
            'zikr' => 'required|boolean',
            'mokoth_duha' => 'required|boolean',
            'lost_time' => 'numeric',
            'duty' => 'numeric',
        ]);
    }

    private function calculateFromToByWeek($startDay, $week): array
    {
        $date = new DateTimeImmutable;
        $day = $date->format('N');
        if ($day < $startDay) {
            $date = $date->modify('-1 week');
        }
        $date = $date->modify('-' . $week . ' weeks');
        $date = $date->modify('+' . ($startDay - $day) . ' days');
        $from = $date->format('Y-m-d');
        $to = $date->modify('+6 days')->format('Y-m-d');

        return [$from, $to];
    }

    private function getProgramAttributesSelect()
    {
        $sums = ['faraed', 'sunan', 'tahajud', 'duha', 'awabeen', 'witr', 'qiam', 'mokoth',
            'bakarah', 'anaam', 'siam', 'awrad', 'hifz', 'zikr', 'mokoth_duha', 'lost_time', 'duty'];
        foreach ($sums as $attribute) {
            $select[] = "SUM({$attribute}) AS {$attribute}";
        }
        $counts = ['tahajud', 'qiam', 'mokoth', 'awrad', 'hifz', 'zikr'];
        foreach ($counts as $attribute) {
            $select[] = "COUNT(NULLIF({$attribute}, 0)) AS {$attribute}_count";
        }

        return implode(',', $select);
    }
}
