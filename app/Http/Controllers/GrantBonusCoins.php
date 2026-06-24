<?php

namespace App\Http\Controllers;

use App\Models\Record;
use App\Models\Student;
use Illuminate\Http\Request;

class GrantBonusCoins extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, Student $student)
    {
        /** @var Student $teacher */
        $teacher = auth()->user();

        // Allow only teachers assigned to the student's group
        if (! teacher_can_add_to_student_group($teacher, $student)) {
            return response()->json([
                'message' => 'You are not allowed to add records for this student\'s group.',
            ], 403);
        }

        // Validate the request
        $validated = $request->validate([
            'coins' => 'required|integer|min:1',
            'description' => 'nullable|string|max:500',
            'date' => 'required|date',
        ]);

        // Create a bonus record (positive points)
        // Store teacher info in details field for tracking who granted the bonus
        // Note: Bonus coins affect coins but NOT XP (xp_points = 0)
        $details = $validated['description'] ?? 'Bonus coins';
        $details .= ' (by: ' . $teacher->name . ', ID: ' . $teacher->id . ')';

        Record::create([
            'student_id' => $student->id,
            'points' => $validated['coins'],
            'xp_points' => 0, // Bonus coins do not affect XP
            'category' => 'bonus',
            'date' => $validated['date'],
            'details' => $details,
        ]);

        // Refresh student to get updated coins
        $student->refresh();

        return response()->json([
            'message' => 'Bonus coins granted successfully.',
            'granted_coins' => $validated['coins'],
            'total_coins' => $student->coins,
        ], 201);
    }
}
