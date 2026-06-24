<?php

namespace App\Http\Controllers;

use App\Models\DynamicProgram;
use App\Models\DynamicProgramAssignment;
use App\Models\DynamicProgramSubmission;
use App\Models\Student;
use DateTimeZone;
use Illuminate\Http\Request;

class StudentDynamicProgramController extends Controller
{
    public function assigned(Student $student)
    {
        $groupModel = $student->groupModel()->first();
        if (! $groupModel) {
            return [];
        }
        $programIds = DynamicProgramAssignment::where('group_id', $groupModel->id)->pluck('dynamic_program_id')->toArray();

        return DynamicProgram::whereIn('id', $programIds)->get();
    }

    public function submit(Request $request, Student $student, DynamicProgram $dynamicProgram)
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'selections' => ['required', 'array'],
        ]);

        // Allow only today or yesterday (Asia/Damascus)
        $tz = new DateTimeZone('Asia/Damascus');
        $today = now($tz)->format('Y-m-d');
        $yesterday = now($tz)->subDay()->format('Y-m-d');
        if (! in_array($data['date'], [$today, $yesterday], true)) {
            return response()->json(['message' => 'يمكن الإرسال لليوم أو الأمس فقط'], 422);
        }

        $existing = DynamicProgramSubmission::where('dynamic_program_id', $dynamicProgram->id)
            ->where('student_id', $student->id)
            ->where('date', $data['date'])
            ->first();

        // Allow update only for today's submission; past submissions are locked
        if ($existing) {
            if ($data['date'] !== $today) {
                return response()->json(['message' => 'لا يمكن تعديل سجلات الأيام السابقة'], 409);
            }
        }

        $fields = $dynamicProgram->fields ?? [];
        $total = 0;
        foreach ($fields as $fi => $field) {
            $sel = $data['selections'][$fi] ?? null;
            if ($sel === null) {
                continue;
            }
            $type = $field['type'] ?? 'single';
            if ($type === 'multi' && is_array($sel)) {
                foreach ($sel as $ci) {
                    $choice = $field['choices'][$ci] ?? null;
                    if ($choice) {
                        $total += (int) ($choice['gems'] ?? 0);
                    }
                }
            } else {
                $choice = $field['choices'][$sel] ?? null;
                if ($choice) {
                    $total += (int) ($choice['gems'] ?? 0);
                }
            }
        }

        if ($existing) {
            $existing->update([
                'selections' => $data['selections'],
                'total_gems' => $total,
            ]);
        } else {
            DynamicProgramSubmission::create([
                'dynamic_program_id' => $dynamicProgram->id,
                'student_id' => $student->id,
                'date' => $data['date'],
                'selections' => $data['selections'],
                'total_gems' => $total,
            ]);
        }

        return response()->json([
            'status' => 'ok',
            'total_gems' => $total,
            'updated' => (bool) $existing,
        ]);
    }

    public function todaySubmission(Student $student, DynamicProgram $dynamicProgram)
    {
        $tz = new DateTimeZone('Asia/Damascus');
        $today = now($tz)->format('Y-m-d');

        $submission = DynamicProgramSubmission::where('dynamic_program_id', $dynamicProgram->id)
            ->where('student_id', $student->id)
            ->where('date', $today)
            ->first(['id', 'date', 'selections', 'total_gems']);

        if (! $submission) {
            return response()->json(null);
        }

        return $submission;
    }

    public function stats(Student $student, DynamicProgram $dynamicProgram)
    {
        $sum = DynamicProgramSubmission::where('dynamic_program_id', $dynamicProgram->id)
            ->where('student_id', $student->id)
            ->sum('total_gems');
        $count = DynamicProgramSubmission::where('dynamic_program_id', $dynamicProgram->id)
            ->where('student_id', $student->id)
            ->count();

        return ['total_gems' => (int) $sum, 'submissions_count' => (int) $count];
    }
}
