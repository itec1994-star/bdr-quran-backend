<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Reset XP to match the total repeated pages count for each student
        // This recalculates XP based on the sum of (surah_pages * repeats) for all repeats

        $students = DB::table('students')->get();

        foreach ($students as $student) {
            // Get all repeats for this student
            $repeats = DB::table('repeats')
                ->where('student_id', $student->id)
                ->get();

            $totalRepeatedPages = 0;

            foreach ($repeats as $repeat) {
                // Get the surah pages count
                $surahPages = DB::table('quran_surahs')
                    ->where('name', $repeat->name)
                    ->value('pages');

                if ($surahPages) {
                    // Calculate repeated pages count: surah_pages * repeats
                    $totalRepeatedPages += $surahPages * $repeat->repeats;
                }
            }

            // Update the student's XP to match the total repeated pages count
            DB::table('students')
                ->where('id', $student->id)
                ->update(['xp' => $totalRepeatedPages]);
        }
    }

    public function down(): void
    {
        // This migration resets XP values, so there's no straightforward way to reverse it
        // The down migration would need to restore the original XP values from a backup
        // For now, we'll leave it empty as this is a data correction migration
    }
};
