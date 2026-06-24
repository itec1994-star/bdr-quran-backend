<?php

namespace App\Http\Controllers;

use App\Models\SilaProgram;
use App\Models\Student;
use Illuminate\Http\Request;

class SilaProgramController extends Controller
{
    public function index(Request $request)
    {
        $group = $request->group;
        $from = $request->from;
        $to = $request->to;

        $studentsQuery = Student::query()->where('idle', false);
        if (isset($group)) {
            $studentsQuery->where('group', $group);
        }
        $studentsQuery->withAvg(['silaPrograms' => function ($query) use ($from, $to): void {
            $query->when($from && $to, function ($query) use ($from, $to): void {
                $query->whereBetween('date', [$from, $to]);
            });
        }], 'points');
        $studentsQuery->withCount(['silaPrograms' => function ($query) use ($from, $to): void {
            $query->when($from && $to, function ($query) use ($from, $to): void {
                $query->whereBetween('date', [$from, $to]);
            });
        }]);

        return response()->json($studentsQuery->get());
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

        if (Student::query()->find($fields['student_id'])->silaPrograms()->where('date', $fields['date'])->exists()) {
            return response()->json(['message' => 'another program exists in the same date'], 422);
        }

        $program = SilaProgram::query()->create($fields);
        $program->calculatePoints();

        return response()->json(['points' => $program->points]);
    }

    public function show(Request $request, SilaProgram $silaProgram)
    {
        return response()->json($silaProgram);
    }

    public function update(Request $request, SilaProgram $silaProgram)
    {
        $fields = $this->validateProgram($request);
        $silaProgram->update($fields);
        $silaProgram->calculatePoints();

        return response()->json(['points' => $silaProgram->points]);
    }

    public function destroy(Request $request, SilaProgram $silaProgram)
    {
        $silaProgram->delete();

        return response(true, 200);
    }

    public function studentPrograms(int $id)
    {
        $programs = Student::query()->where('idle', false)
            ->find($id)
            ->silaPrograms()
            ->where('date', '>=', '2024-09-01');

        $data = [
            'average' => $programs->average('points'),
            'list' => $programs->get(),
        ];

        return response()->json($data);
    }

    public function validateProgram(Request $request)
    {
        return $request->validate([
            'student_id' => 'required|integer',
            'date' => 'required|date',
            'tawasul_parents' => 'required|boolean',
            'siwak' => 'required|boolean',
            'iqam_salah' => 'required|integer',
            'doaa_abi_dardaa' => 'required|boolean',
            'athkar_salah' => 'required|integer',
            'aafat_lisan' => 'required|boolean',
            'salah_in_mubah' => 'required|integer',
            'salah_in_time' => 'required|integer',
            'qadaa_hajat_alakh' => 'required|boolean',
            'ibtisama' => 'required|boolean',
            'drink_sitting' => 'required|boolean',
            'mukuth' => 'required|boolean',
            'ayat_kursi' => 'required|integer',
            'thanks' => 'required|boolean',
            'doaa_tawajoh' => 'required|integer',
            'salam' => 'required|boolean',
            'istishfaa' => 'required|boolean',
            'aadab_tarik' => 'required|boolean',
            'isbagh_wodoo' => 'required|boolean',
            'basmalah' => 'required|boolean',
            'keep_in_wodoo' => 'required|boolean',
            'bir_parents' => 'required|boolean',
            'tahleel' => 'required|boolean',
            'sleep_sunan' => 'required|boolean',
            'taridat' => 'required|boolean',
            'jumaa_tabkeer' => ['boolean', $this->validateFriday($request)],
            'jumaa_kahef' => ['boolean', $this->validateFriday($request)],
            'jumaa_ightisal' => ['boolean', $this->validateFriday($request)],
            'jumaa_salah_nabi' => ['boolean', $this->validateFriday($request)],
        ]);
    }

    private function validateFriday(Request $request)
    {
        return function ($attribute, $value, $fail) use ($request): void {
            $day = date('l', strtotime($request->date));
            if ($value and $day !== 'Friday') {
                $fail('jumaa sunan must be in Friday');
            }
        };
    }
}
