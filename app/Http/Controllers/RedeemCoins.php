<?php

namespace App\Http\Controllers;

use App\Models\Record;
use App\Models\Student;
use Illuminate\Http\Request;

class RedeemCoins extends Controller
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
                'message' => 'You do not have permission to redeem coins.',
            ], 403);
        }

        // Validate the request
        $validated = $request->validate([
            'coins' => 'required|integer|min:1',
            'description' => 'nullable|string|max:500',
            'date' => 'required|date',
        ]);

        // Check if student has enough coins
        if ($student->coins < $validated['coins']) {
            return response()->json([
                'message' => 'Student does not have enough coins to redeem.',
                'available_coins' => $student->coins,
                'requested_coins' => $validated['coins'],
            ], 422);
        }

        // Create a redemption record (negative points)
        // Store teacher info in details field for tracking who redeemed the coins
        // Note: Redemption affects coins but NOT XP (xp_points = 0)
        $details = $validated['description'] ?? 'Coin redemption';
        $details .= ' (by: ' . $teacher->name . ', ID: ' . $teacher->id . ')';

        Record::create([
            'student_id' => $student->id,
            'points' => -$validated['coins'],
            'xp_points' => 0, // Redemption does not affect XP
            'category' => 'redemption',
            'date' => $validated['date'],
            'details' => $details,
        ]);

        // Refresh student to get updated coins
        $student->refresh();

        return response()->json([
            'message' => 'Coins redeemed successfully.',
            'redeemed_coins' => $validated['coins'],
            'remaining_coins' => $student->coins,
        ], 201);
    }
}
