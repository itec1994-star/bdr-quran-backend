<?php

namespace App\Services;

use App\Models\Record;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class StudentRankingService
{
    /**
     * Recalculate rankings for a specific student
     * This updates both system-wide and group rankings for the student and their peers
     *
     * @param  int  $studentId  The student ID to recalculate rankings for
     * @param  bool  $withRewards  Whether to award rank improvement rewards (default: true)
     */
    public function recalculateForStudent(int $studentId, bool $withRewards = true): void
    {
        $student = Student::find($studentId);

        if (! $student || $student->idle) {
            return;
        }

        // Recalculate system-wide rank for this student
        $this->recalculateSystemWideRankForStudent($student, $withRewards);

        // Recalculate group rank for this student and their group
        $this->recalculateGroupRankForGroup($student->group);
    }

    /**
     * Recalculate all rankings (system-wide and group) for all students
     *
     * @param  bool  $withRewards  Whether to award rank improvement rewards (default: false for bulk operations)
     */
    public function recalculateAll(bool $withRewards = false): void
    {
        $this->recalculateAllSystemWideRankings($withRewards);
        $this->recalculateAllGroupRankings();
    }

    /**
     * Recalculate group rankings for all students in a specific group
     */
    public function recalculateGroupRankForGroup(string $group): void
    {
        // First, set all idle students' group ranks to null in this group
        DB::table('students')
            ->where('idle', true)
            ->where('group', $group)
            ->update(['group_rank' => null]);

        // Get active students in this group ordered by xp
        $students = Student::where('idle', false)
            ->where('group', $group)
            ->orderBy('xp', 'desc')
            ->orderBy('id', 'asc')
            ->get(['id', 'xp']);

        $rank = 1;
        $previousXp = null;
        $studentsWithSameRank = 0;

        foreach ($students as $student) {
            // If xp are different from previous student, update rank
            if ($previousXp !== null && $student->xp !== $previousXp) {
                $rank += $studentsWithSameRank;
                $studentsWithSameRank = 1;
            } else {
                $studentsWithSameRank++;
            }

            DB::table('students')
                ->where('id', $student->id)
                ->update(['group_rank' => $rank]);

            $previousXp = $student->xp;
        }
    }

    /**
     * Recalculate system-wide rankings for all students
     *
     * @param  bool  $withRewards  Whether to award rank improvement rewards (not recommended for bulk operations)
     */
    public function recalculateAllSystemWideRankings(bool $withRewards = false): void
    {
        // First, set all idle students' ranks to null
        DB::table('students')
            ->where('idle', true)
            ->update(['system_wide_rank' => null]);

        // Get all active students ordered by xp (descending) and id (ascending for tie-breaking)
        $students = Student::where('idle', false)
            ->orderBy('xp', 'desc')
            ->orderBy('id', 'asc')
            ->get(['id', 'xp']);

        $rank = 1;
        $previousXp = null;
        $studentsWithSameRank = 0;

        foreach ($students as $student) {
            // If xp are different from previous student, update rank
            if ($previousXp !== null && $student->xp !== $previousXp) {
                $rank += $studentsWithSameRank;
                $studentsWithSameRank = 1;
            } else {
                $studentsWithSameRank++;
            }

            DB::table('students')
                ->where('id', $student->id)
                ->update(['system_wide_rank' => $rank]);

            $previousXp = $student->xp;
        }
    }

    /**
     * Recalculate group rankings for all students
     */
    public function recalculateAllGroupRankings(): void
    {
        // First, set all idle students' group ranks to null
        DB::table('students')
            ->where('idle', true)
            ->update(['group_rank' => null]);

        // Get all unique groups (including groups with idle students)
        $groups = Student::distinct()
            ->pluck('group');

        foreach ($groups as $group) {
            $this->recalculateGroupRankForGroup($group);
        }
    }

    /**
     * Recalculate system-wide rank for a specific student
     *
     * @param  Student  $student  The student to recalculate rank for
     * @param  bool  $withRewards  Whether to award rank improvement rewards
     */
    private function recalculateSystemWideRankForStudent(Student $student, bool $withRewards = true): void
    {
        // Store the old rank before recalculation
        $oldRank = $student->system_wide_rank;

        // Count how many non-idle students have more xp (or same xp but lower id)
        $newRank = Student::where('idle', false)
            ->where(function ($query) use ($student) {
                $query->where('xp', '>', $student->xp)
                    ->orWhere(function ($q) use ($student) {
                        $q->where('xp', '=', $student->xp)
                            ->where('id', '<', $student->id);
                    });
            })
            ->count() + 1;

        // Update the rank in the database
        DB::table('students')
            ->where('id', $student->id)
            ->update(['system_wide_rank' => $newRank]);

        // Handle rank change rewards/penalties only if withRewards is true
        if ($withRewards && $oldRank !== null && $newRank < $oldRank) {
            // Rank improved (went up = lower number)
            $ranksGained = $oldRank - $newRank;
            $this->handleRankImprovement($student, $oldRank, $newRank, $ranksGained);
        } elseif ($oldRank !== null && $newRank > $oldRank) {
            // Rank worsened (went down = higher number)
            // Clean up invalid rank improvement records
            $this->cleanupInvalidRankRecords($student, $oldRank, $newRank);
        }
    }

    /**
     * Handle rank improvement rewards and penalties
     * Uses config values for rewards and penalties
     */
    private function handleRankImprovement(Student $student, int $oldRank, int $newRank, int $ranksGained): void
    {
        // Get reward/penalty values from config
        $improvementPerRank = config('reward.ranking.improvement_per_rank');
        $penaltyPerSurpass = config('reward.ranking.penalty_per_surpass');

        // Award points to the student who improved
        $pointsAwarded = $ranksGained * $improvementPerRank;
        $penaltyPoints = $penaltyPerSurpass;

        // Find all students who were surpassed (those who had ranks between newRank and oldRank-1)
        // These are students whose rank is now worse because this student moved up
        $surpassedStudents = Student::where('idle', false)
            ->where('id', '!=', $student->id)
            ->where('system_wide_rank', '>=', $newRank)
            ->where('system_wide_rank', '<', $oldRank)
            ->get();

        // Use DB::table()->insert() to bypass Record model's create logic
        // This prevents triggering rank recalculation and double-counting xp
        DB::table('records')->insert([
            'student_id' => $student->id,
            'points' => $pointsAwarded,
            'xp_points' => 0,
            'category' => 'rank_improvement',
            'date' => now(),
            'details' => "Rank improved from {$oldRank} to {$newRank} (+{$ranksGained} ranks)",
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Deduct penalty points from each surpassed student
        foreach ($surpassedStudents as $surpassedStudent) {
            DB::table('records')->insert([
                'student_id' => $surpassedStudent->id,
                'points' => -$penaltyPoints,
                'xp_points' => 0,
                'category' => 'rank_penalty',
                'date' => now(),
                'details' => "Surpassed by student #{$student->id} ({$student->name})",
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Update coins for the improving student and all surpassed students
        $this->updateCoinsForStudents(collect([$student, ...$surpassedStudents]));

        // Recalculate all system-wide rankings to ensure surpassed students' ranks are updated
        // Use withRewards=false to prevent infinite loops
        $this->recalculateAllSystemWideRankings(false);
        $this->recalculateAllGroupRankings();
    }

    /**
     * Clean up invalid rank improvement and penalty records when a student's rank worsens.
     * Instead of deleting ALL records (nuclear), this proportionally adjusts them:
     * - Parses the original "base rank" from the earliest rank_improvement details
     * - Soft-deletes all old rank_improvement/rank_penalty records via DB::table (bypasses model events)
     * - Re-creates proportional records if the student still has a net improvement over their base rank
     *
     * @param  Student  $student  The student whose rank worsened
     * @param  int  $oldRank  The previous (better) rank
     * @param  int  $newRank  The new (worse) rank
     */
    private function cleanupInvalidRankRecords(Student $student, int $oldRank, int $newRank): void
    {
        $improvementPerRank = config('reward.ranking.improvement_per_rank');
        $penaltyPerSurpass = config('reward.ranking.penalty_per_surpass');

        // Find the base rank from the earliest rank_improvement record
        $earliestImprovement = Record::where('student_id', $student->id)
            ->where('category', 'rank_improvement')
            ->whereNull('deleted_at')
            ->orderBy('id', 'asc')
            ->first();

        if (! $earliestImprovement) {
            // No rank_improvement records to clean up
            return;
        }

        $baseRank = $this->parseBaseRankFromDetails($earliestImprovement->details);
        if ($baseRank === null) {
            $baseRank = $newRank;
        }

        // Collect IDs of penalized students before soft-deleting
        $penalizedStudentIds = Record::where('category', 'rank_penalty')
            ->where('details', 'like', "%student #{$student->id}%")
            ->whereNull('deleted_at')
            ->pluck('student_id')
            ->unique()
            ->toArray();

        // Soft-delete all existing rank_improvement records for this student via DB::table
        // (bypasses model events to avoid re-entrant cleanup calls)
        DB::table('records')
            ->where('student_id', $student->id)
            ->where('category', 'rank_improvement')
            ->whereNull('deleted_at')
            ->update(['deleted_at' => now()]);

        // Soft-delete all existing rank_penalty records caused by this student
        DB::table('records')
            ->where('category', 'rank_penalty')
            ->where('details', 'like', "%student #{$student->id}%")
            ->whereNull('deleted_at')
            ->update(['deleted_at' => now()]);

        // Recalculate all rankings first so other students' ranks are fresh
        // before we determine who is still surpassed
        $this->recalculateAllSystemWideRankings(false);

        // Re-fetch current rank after full recalculation
        $student->refresh();
        $currentRank = $student->system_wide_rank;

        // Check if the student still has a net improvement over their base rank
        if ($currentRank < $baseRank) {
            // Student still has a net improvement — re-create proportional records
            $netRanksGained = $baseRank - $currentRank;
            $pointsAwarded = $netRanksGained * $improvementPerRank;

            DB::table('records')->insert([
                'student_id' => $student->id,
                'points' => $pointsAwarded,
                'xp_points' => 0,
                'category' => 'rank_improvement',
                'date' => now(),
                'details' => "Rank improved from {$baseRank} to {$currentRank} (+{$netRanksGained} ranks)",
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Re-create rank_penalty records only for students still surpassed
            // After full recalculation, surpassed students are those pushed below the student
            // (rank > currentRank) up to and including the student's original base rank position
            $stillSurpassed = Student::where('idle', false)
                ->where('id', '!=', $student->id)
                ->where('system_wide_rank', '>', $currentRank)
                ->where('system_wide_rank', '<=', $baseRank)
                ->get();

            foreach ($stillSurpassed as $surpassedStudent) {
                DB::table('records')->insert([
                    'student_id' => $surpassedStudent->id,
                    'points' => -$penaltyPerSurpass,
                    'xp_points' => 0,
                    'category' => 'rank_penalty',
                    'date' => now(),
                    'details' => "Surpassed by student #{$student->id} ({$student->name})",
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Add newly penalized students to the list for coin updates
            $newPenalizedIds = $stillSurpassed->pluck('id')->toArray();
            $penalizedStudentIds = array_unique(array_merge($penalizedStudentIds, $newPenalizedIds));
        }

        // Update coins for the student and all affected penalized students
        $this->updateCoinsForStudents(
            collect([$student->id, ...$penalizedStudentIds])
                ->unique()
                ->map(fn ($id) => Student::find($id))
                ->filter()
        );

        // Final ranking recalculation to ensure consistency after coin changes
        $this->recalculateAllSystemWideRankings(false);
        $this->recalculateAllGroupRankings();
    }

    /**
     * Parse the "from" base rank from a rank_improvement details string.
     * Expected format: "Rank improved from {baseRank} to {newRank} (+{n} ranks)"
     */
    private function parseBaseRankFromDetails(string $details): ?int
    {
        if (preg_match('/Rank improved from (\d+) to/', $details, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * Update coins for a collection of students by recalculating from their records.
     */
    private function updateCoinsForStudents($students): void
    {
        foreach ($students as $student) {
            $student->refresh();
            $student->load('records');
            $pointsData = $student->points();
            $student->coins = $pointsData['all'];
            $student->save();
        }
    }
}
