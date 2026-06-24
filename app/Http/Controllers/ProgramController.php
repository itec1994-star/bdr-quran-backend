<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\Record;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ProgramController extends Controller
{
    public function index()
    {
        return Program::all();
    }

    public function store(Request $request)
    {
        $request['date'] = new Carbon($request['date']);
        $validated = $this->validateProgram($request['student_id'], null);
        $validated['date'] = $request['date'];
        /** @var \App\Models\Student $teacher */
        $teacher = auth()->user();
        $target = Student::query()->find($validated['student_id']);
        if (! teacher_can_add_to_student_group($teacher, $target)) {
            return response()->json([
                'message' => 'You are not allowed to add records for this student\'s group.',
            ], 403);
        }
        $validated['mark'] = $this->calculatePoints($validated);
        $program = Program::create($validated);

        return response()->json($program, 201);
    }

    public function show(Program $program)
    {
        return $program;
    }

    public function update(Request $request, Program $program)
    {
        $request['date'] = new Carbon($request['date']);
        $validated = $this->validateProgram($request['student_id'], $program->id);
        $validated['date'] = $request['date'];
        $validated['mark'] = $this->calculatePoints($validated);

        $program->updateProgram($validated);

        return response()->json($program, 200);
    }

    public function destroy(Program $program)
    {
        Record::find($program->record_id)->delete();
        $program->delete();

        $res = [
            'message' => 'Program deleted successfully.',
            'program' => $program,
        ];

        return response()->json($res, 200);
    }

    public function validateProgram($std_id, $id)
    {
        return request()->validate([
            'student_id' => 'required',
            'date' => 'required|unique:programs,date,' . $id . ',id,student_id,' . $std_id,
            'e_siam' => 'required',
            'zikr' => 'required',
            'fjr_on_mosq' => 'required',
            // 'doaa' => 'required',
            'mkoth' => 'required',
            'mkoth_doha' => 'required',
            'doha' => 'required',
            'awabeen' => 'required',
            'wetr' => 'required',
            'traweh_full' => 'required',
            'hifz' => '',
            'tilawe' => '',
            'tilawe_m' => '',
            'traweh' => '',
            'tahjd_hours' => '',
            'fraed' => '',
            'sinan' => '',
            'tahlil' => '',
            'new_pages' => '',
            'tikrar_pages' => '',
        ]);
    }

    public function calculatePoints($program)
    {
        $mark = 0;
        switch ($program['e_siam']) {
            case '100%':
                $mark += 5;
                break;
            case '-30':
                $mark += 4;
                break;
            case '-60':
                $mark += 3;
                break;
            case '-120':
                $mark += 2;
                break;
            case '0%':
                $mark += 0;
                break;
        }
        $mark += $program['zikr'] ? 5 : 0;
        $mark += $program['fjr_on_mosq'] ? 5 : 0;
        // $mark += $program['doaa'] ? 5 : 0;
        $mark += $program['mkoth'] ? 5 : 0;
        $mark += $program['mkoth_doha'] ? 10 : 0;
        $mark += $program['doha'] ? 2 : 0;
        $mark += $program['awabeen'] ? 1 : 0;
        $mark += $program['wetr'] ? 2 : 0;
        $mark += $program['hifz'] * 11;
        $mark += $program['tilawe'] * 0.15;
        $mark += $program['tilawe_m'] * 0.4;
        if ($program['traweh_full']) {
            $mark += $program['traweh'] * 0.9;
        } else {
            $mark += $program['traweh'] * 0.45;
        }
        $mark += $program['tahjd_hours'] * 11;
        $mark += ($program['fraed'] - 5) * 5;
        $mark += $program['sinan'] * 0.25;
        $mark += $program['tahlil'] * 0.0032;

        return $mark;
    }
}
