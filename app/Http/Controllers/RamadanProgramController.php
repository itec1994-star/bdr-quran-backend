<?php

namespace App\Http\Controllers;

use App\Models\RamadanProgram;
use App\Models\RamadanSituations;
use App\Models\RamadanStudentProperties;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RamadanProgramController extends Controller
{
    public function index(Request $request)
    {
        $group = $request->group;
        $from = $request->from;
        $to = $request->to;

        $studentsQuery = Student::query()->where('idle', false);
        $studentsQuery->when($group, function ($query, $group): void {
            $query->where('group', $group);
        });
        $filterByDate = function (Builder $query) use ($from, $to): void {
            $query->when($from && $to, function ($query) use ($from, $to): void {
                $query->whereBetween('date', [$from, $to]);
            });
        };
        $studentsQuery->withCount(['ramadanPrograms' => $filterByDate]);
        $studentsQuery->withAvg(['ramadanPrograms' => $filterByDate], 'mark');
        $studentsQuery->withSum(['ramadanPrograms' => $filterByDate], 'tahlil');
        $studentsQuery->withSum(['ramadanPrograms' => $filterByDate], 'suhbah_hours');
        $studentsQuery->withSum(['ramadanPrograms' => $filterByDate], 'new_pages');
        $studentsQuery->withSum(['ramadanPrograms' => $filterByDate], 'tikrar_pages');
        $studentsQuery->withSum(['ramadanPrograms' => $filterByDate], 'e_siam');
        $studentsQuery->withSum(['ramadanPrograms' => $filterByDate], 'bir_points');
        $studentsQuery->withSum(['ramadanPrograms' => $filterByDate], 'mujahada_points');
        $studentsQuery->withSum(['ramadanPrograms' => $filterByDate], 'tilaweh');
        $studentsQuery->withSum(['ramadanPrograms' => $filterByDate], 'tilaweh_m');
        $students = $studentsQuery->get();
        foreach ($students as $student) {
            $student['ramadan_programs_avg_mark'] = round($student['ramadan_programs_avg_mark']);
        }

        return response()->json($students);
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
        if (Student::query()->find($fields['student_id'])->ramadanPrograms()->where('date', $fields['date'])->exists()) {
            return response()->json(['message' => 'another program exists in the same date'], 422);
        }

        if (isset($request->tilaweh_avg) || isset($request->new_pages_goal) || isset($request->tikrar_pages_goal)) {
            $data = ['student_id' => $request->student_id];
            $updateColumns = [];

            if (isset($request->tilaweh_avg)) {
                $data['tilaweh_avg'] = $request->tilaweh_avg;
                $updateColumns[] = 'tilaweh_avg';
            }
            if (isset($request->new_pages_goal)) {
                $data['new_pages_goal'] = $request->new_pages_goal;
                $updateColumns[] = 'new_pages_goal';
            }
            if (isset($request->tikrar_pages_goal)) {
                $data['tikrar_pages_goal'] = $request->tikrar_pages_goal;
                $updateColumns[] = 'tikrar_pages_goal';
            }

            RamadanStudentProperties::query()->upsert(
                [$data],
                ['student_id'],
                $updateColumns
            );
        } elseif (($properties = RamadanStudentProperties::query()->firstWhere('student_id', $request->student_id)) == null
        || $properties->tilaweh_avg === null || $properties->new_pages_goal === null || $properties->tikrar_pages_goal === null
        ) {
            return response()->json(['message' => 'tilaweh_avg, new_pages_goal, or tikrar_pages_goal is empty'], 422);
        }

        $ramadanProgram = RamadanProgram::query()->create($fields);
        $this->getSituations($request, $ramadanProgram);
        $ramadanProgram->calculateColors();

        return response()->json($ramadanProgram->result());
    }

    public function show(Request $request, RamadanProgram $ramadanProgram)
    {
        $ramadanProgram['result'] = $ramadanProgram->result();

        return response()->json($ramadanProgram);
    }

    public function update(Request $request, RamadanProgram $ramadanProgram)
    {
        $fields = $this->validateProgram($request);
        $ramadanProgram->update($fields);
        $ramadanProgram->situations()->delete();
        $this->getSituations($request, $ramadanProgram);
        $ramadanProgram->calculateColors();

        return response()->json($ramadanProgram->result());
    }

    public function destroy(Request $request, RamadanProgram $ramadanProgram)
    {
        return response($ramadanProgram->delete(), 200);
    }

    public function studentPrograms(Request $request, int $id)
    {
        $from = $request->from;
        $to = $request->to;

        $programs = Student::query()->find($id)->ramadanPrograms()->orderBy('date');
        $programs->when($from && $to, function ($query) use ($from, $to): void {
            $query->whereBetween('date', [$from, $to]);
        });
        $colors = ['green' => 0, 'yellow' => 0, 'red' => 0];
        $stats = RamadanProgram::query()
            ->selectRaw('sum(suhbah_hours) suhbah_hours, sum(tilaweh) tilaweh, sum(tilaweh_m) tilaweh_m, sum(new_pages) new_pages, sum(tikrar_pages) tikrar_pages, avg(mark) mark, sum(tahlil) tahlil, sum(zikr_hours)')
            ->when($from && $to, function ($query) use ($from, $to): void {
                $query->whereBetween('date', [$from, $to]);
            })
            ->firstWhere('student_id', $id);
        $stats['bir'] = RamadanSituations::query()
            ->where('type', 'bir')
            ->selectRaw('sum(positive) as positive, (count(*) - sum(positive)) as negative')
            ->whereIn('ramadan_program_id', function ($query) use ($id): void {
                $query->select('id')->from('ramadan_programs')->where('student_id', $id);
            })
            ->first();
        $stats['mujahada'] = RamadanSituations::query()
            ->where('type', 'mujahada')
            ->selectRaw('sum(positive) as positive, (count(*) - sum(positive)) as negative')
            ->whereIn('ramadan_program_id', function ($query) use ($id): void {
                $query->select('id')->from('ramadan_programs')->where('student_id', $id);
            })
            ->first();
        $result = $programs->get()->map(function ($program) use (&$colors) {
            // $colors[$program->suhbah_color]++; // Ignore suhbah colors for 2025
            $colors[$program->new_color]++;
            $colors[$program->tikrar_color]++;
            $colors[$program->program_color]++;
            $colors[$program->e_siam_color]++;

            // $colors[$program->bir_color]++;
            // if ($program->mujahada_color) {
            //     $colors[$program->mujahada_color]++;
            // }
            return $program->result();
        });
        $data = [
            'colors' => $colors,
            'statistics' => $stats,
            'list' => $result,
        ];

        return response()->json($data);
    }

    public function studentsProperties(Request $request)
    {
        $group = $request->group;

        $studentsQuery = Student::query()->where('idle', false);
        if (isset($group)) {
            $studentsQuery->where('group', $group);
        }
        $studentsQuery->with('ramadanProperties');

        return response()->json($studentsQuery->get());
    }

    public function editStudentProperties(Request $request, Student $student)
    {
        $fields = $request->validate([
            'new_pages_goal' => 'required|numeric',
            'tikrar_pages_goal' => 'required|numeric',
        ]);

        $properties = $student->ramadanProperties()->update($fields);

        $student->ramadanPrograms()->update([
            'new_color' => DB::raw("
                CASE
                    WHEN new_pages >= {$fields['new_pages_goal']} THEN 'green'
                    WHEN new_pages >= {$fields['new_pages_goal']} / 2 THEN 'yellow'
                    ELSE 'red'
                END
            "),
            'tikrar_pages' => DB::raw("
                CASE
                    WHEN tikrar_pages >= {$fields['tikrar_pages_goal']} THEN 'green'
                    WHEN tikrar_pages >= {$fields['tikrar_pages_goal']} / 2 THEN 'yellow'
                    ELSE 'red'
                END
            "),
        ]);

        return response()->json($properties);
    }

    private function validateProgram(Request $request)
    {
        return $request->validate([
            'student_id' => 'required|integer',
            'date' => 'required|date',
            'tilaweh' => 'required|integer',
            'tilaweh_m' => 'required|integer',
            'hifz' => 'required|numeric',
            'new_pages' => 'required|numeric',
            'tikrar_pages' => 'required|numeric',
            'tahajud' => 'required|numeric',
            'mkoth' => 'required|numeric',
            'taraweh' => 'required|integer',
            'taraweh_full' => 'required|boolean',
            'e_siam' => 'required|numeric',
            'tahlil' => 'required|integer',
            'faraed' => 'required|integer',
            'sunan' => 'required|integer',
            'duha' => 'required|boolean',
            'awabeen' => 'required|boolean',
            'wetr' => 'required|boolean',
            'faraed_on_time' => 'required|integer',
            'tikrar_on_faraed' => 'required|integer',
            'zikr' => 'required|boolean',
            'zikr_tahajud' => 'required|boolean',
            'fajr_on_mosque' => 'required|boolean',
            'mokoth_duha' => 'required|boolean',
            'suhur_on_time' => 'required|boolean',
            'study' => 'nullable',
            'zikr_hours' => 'required|numeric',
        ]);
    }

    private function getSituations(Request $request, $ramadanProgram)
    {
        $birSituations = collect($request->bir_situations);
        if ($birSituations) {
            $birSituations = $birSituations->whereNotNull('title')->map(function ($situation) {
                $situation['type'] = 'bir';

                return $situation;
            });
            $ramadanProgram->situations()->createMany($birSituations);
        }

        $mujahadaSituations = collect($request->mujahada_situations);
        if ($mujahadaSituations) {
            $mujahadaSituations = $mujahadaSituations->whereNotNull('title')->map(function ($situation) {
                $situation['type'] = 'mujahada';

                return $situation;
            });
            $ramadanProgram->situations()->createMany($mujahadaSituations);
        }
    }
}
