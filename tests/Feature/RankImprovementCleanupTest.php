<?php

use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\QuranSurah;
use App\Models\Record;
use App\Models\Repeat;
use App\Models\RepeatRecord;
use App\Models\Student;
use App\Services\RepeatRecordService;
use App\Services\StudentRankingService;
use Database\Seeders\QuranSurahSeeder;

beforeEach(function () {
    // Seed Quran surahs for repeat record tests
    $this->seed(QuranSurahSeeder::class);

    $this->group1 = Group::factory()->create(['name' => 'Group 1']);

    // Create three students with different XP levels
    $this->studentA = Student::factory()->create([
        'name' => 'Student A',
        'group' => 'Group 1',
        'coins' => 100,
        'xp' => 100,
        'idle' => false,
    ]);

    $this->studentB = Student::factory()->create([
        'name' => 'Student B',
        'group' => 'Group 1',
        'coins' => 80,
        'xp' => 80,
        'idle' => false,
    ]);

    $this->studentC = Student::factory()->create([
        'name' => 'Student C',
        'group' => 'Group 1',
        'coins' => 60,
        'xp' => 60,
        'idle' => false,
    ]);

    // Create teacher with group access for authorization
    $this->teacher = Student::factory()->create(['group' => 'Group 1']);
    GroupTeacherRole::create([
        'group_id' => $this->group1->id,
        'student_id' => $this->teacher->id,
        'role' => 'assistant_teacher',
    ]);

    // Create initial records to back XP values (recalculateXp uses SUM from records)
    DB::table('records')->insert([
        [
            'student_id' => $this->studentA->id,
            'points' => 100,
            'xp_points' => 100,
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'student_id' => $this->studentB->id,
            'points' => 80,
            'xp_points' => 80,
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'student_id' => $this->studentC->id,
            'points' => 60,
            'xp_points' => 60,
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentA->refresh();
    $this->studentB->refresh();
    $this->studentC->refresh();

    // Verify initial state: A(rank 1), B(rank 2), C(rank 3)
    expect($this->studentA->system_wide_rank)->toBe(1);
    expect($this->studentB->system_wide_rank)->toBe(2);
    expect($this->studentC->system_wide_rank)->toBe(3);
});

it('removes rank improvement records when deleting a quran record causes rank to worsen', function () {
    // Student C adds a quran record with enough XP to jump to rank 1
    // Since new/old pages don't give XP (config: xp.new=0, xp.old=0), we need to use repeats
    // But for this test, let's directly create a Record with XP to simulate the scenario
    $record = Record::create([
        'student_id' => $this->studentC->id,
        'points' => 50,  // 50 coins
        'xp_points' => 50,  // 50 XP (this will make total 110 XP)
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->studentC->refresh();
    $this->studentA->refresh();
    $this->studentB->refresh();

    // Student C should now be rank 1 (110 XP), A is rank 2 (100 XP), B is rank 3 (80 XP)
    expect($this->studentC->system_wide_rank)->toBe(1);
    expect($this->studentA->system_wide_rank)->toBe(2);
    expect($this->studentB->system_wide_rank)->toBe(3);

    // Student C should have received rank_improvement record (jumped 2 ranks: 3 -> 1)
    $rankImprovementRecords = Record::where('student_id', $this->studentC->id)
        ->where('category', 'rank_improvement')
        ->get();
    expect($rankImprovementRecords->count())->toBe(1);
    expect($rankImprovementRecords->first()->points)->toBe(20); // 2 ranks * 10 points

    // Student A and B should have received rank_penalty records
    $studentAPenalties = Record::where('student_id', $this->studentA->id)
        ->where('category', 'rank_penalty')
        ->get();
    expect($studentAPenalties->count())->toBe(1);

    $studentBPenalties = Record::where('student_id', $this->studentB->id)
        ->where('category', 'rank_penalty')
        ->get();
    expect($studentBPenalties->count())->toBe(1);

    // Now delete the record that caused the rank improvement
    $record->delete();

    $this->studentC->refresh();
    $this->studentA->refresh();
    $this->studentB->refresh();

    // Rankings should be restored: A(rank 1), B(rank 2), C(rank 3)
    expect($this->studentA->system_wide_rank)->toBe(1);
    expect($this->studentB->system_wide_rank)->toBe(2);
    expect($this->studentC->system_wide_rank)->toBe(3);

    // Student C's XP should be back to 60
    expect($this->studentC->xp)->toEqual(60);

    // CRITICAL: Student C's rank_improvement record should be deleted
    // because they no longer deserve it (rank went from 1 back to 3)
    $rankImprovementRecordsAfter = Record::where('student_id', $this->studentC->id)
        ->where('category', 'rank_improvement')
        ->whereNull('deleted_at')
        ->get();
    expect($rankImprovementRecordsAfter->count())->toBe(0);

    // Student A and B's rank_penalty records should also be deleted
    // because they were not actually surpassed in the final state
    $studentAPenaltiesAfter = Record::where('student_id', $this->studentA->id)
        ->where('category', 'rank_penalty')
        ->whereNull('deleted_at')
        ->get();
    expect($studentAPenaltiesAfter->count())->toBe(0);

    $studentBPenaltiesAfter = Record::where('student_id', $this->studentB->id)
        ->where('category', 'rank_penalty')
        ->whereNull('deleted_at')
        ->get();
    expect($studentBPenaltiesAfter->count())->toBe(0);
});

it('removes rank improvement records when deleting a repeat record causes rank to worsen', function () {
    $surah = QuranSurah::find(1); // 10 pages

    // Teacher creates a repeat record for Student C with enough repeats to gain significant XP
    // repeats give XP with multiplier 1 (config: xp.repeat=1)
    // 5 repeats * 10 pages * 1 = 50 XP
    $this->actingAs($this->teacher, 'student');

    $response = $this->post(route('repeat-record.store', ['student' => $this->studentC]), [
        [
            'id' => -1,
            'name' => $surah->name,
            'repeats' => 5,
            'last_repeat' => now(),
            'mark' => 9,
            'method' => 'l',
            'status' => 'accepted',
        ],
    ]);

    $response->assertSuccessful();

    $this->studentC->refresh();
    $this->studentA->refresh();
    $this->studentB->refresh();

    // Student C should now have 110 XP (60 + 50) and be rank 1
    expect($this->studentC->xp)->toEqual(110);
    expect($this->studentC->system_wide_rank)->toBe(1);
    expect($this->studentA->system_wide_rank)->toBe(2);
    expect($this->studentB->system_wide_rank)->toBe(3);

    // Student C should have received rank_improvement record
    $rankImprovementRecords = Record::where('student_id', $this->studentC->id)
        ->where('category', 'rank_improvement')
        ->get();
    expect($rankImprovementRecords->count())->toBe(1);

    // Get the repeat record to delete it
    $repeatRecord = RepeatRecord::where('name', $surah->name)
        ->orderBy('created_at', 'desc')
        ->first();
    expect($repeatRecord)->not->toBeNull();

    // Delete the repeat record
    $repeatRecordService = app(RepeatRecordService::class);
    $repeatRecordService->delete($repeatRecord);

    $this->studentC->refresh();
    $this->studentA->refresh();
    $this->studentB->refresh();

    // Rankings should be restored: A(rank 1), B(rank 2), C(rank 3)
    expect($this->studentA->system_wide_rank)->toBe(1);
    expect($this->studentB->system_wide_rank)->toBe(2);
    expect($this->studentC->system_wide_rank)->toBe(3);

    // Student C's XP should be back to 60
    expect($this->studentC->xp)->toEqual(60);

    // CRITICAL: Student C's rank_improvement record should be deleted
    $rankImprovementRecordsAfter = Record::where('student_id', $this->studentC->id)
        ->where('category', 'rank_improvement')
        ->whereNull('deleted_at')
        ->get();
    expect($rankImprovementRecordsAfter->count())->toBe(0);
});

it('removes rank improvement records when updating a record to reduce XP causes rank to worsen', function () {
    // Create a record directly with high XP for Student C
    $record = Record::create([
        'student_id' => $this->studentC->id,
        'points' => 50,
        'xp_points' => 50,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->studentC->refresh();
    $this->studentA->refresh();
    $this->studentB->refresh();

    // Student C should now have 110 XP and be rank 1
    expect($this->studentC->xp)->toEqual(110);
    expect($this->studentC->system_wide_rank)->toBe(1);
    expect($this->studentA->system_wide_rank)->toBe(2);
    expect($this->studentB->system_wide_rank)->toBe(3);

    // Student C should have rank_improvement record
    $rankImprovementCount = Record::where('student_id', $this->studentC->id)
        ->where('category', 'rank_improvement')
        ->whereNull('deleted_at')
        ->count();
    expect($rankImprovementCount)->toBe(1);

    // Now update the record to reduce XP significantly
    $record->update([
        'points' => 5,
        'xp_points' => 5,
    ]);

    $this->studentC->refresh();
    $this->studentA->refresh();
    $this->studentB->refresh();

    // Student C should be back to rank 3 (65 XP < 80 < 100)
    expect($this->studentC->xp)->toEqual(65);
    expect($this->studentA->system_wide_rank)->toBe(1);
    expect($this->studentB->system_wide_rank)->toBe(2);
    expect($this->studentC->system_wide_rank)->toBe(3);

    // CRITICAL: Student C's rank_improvement record should be deleted
    $rankImprovementCountAfter = Record::where('student_id', $this->studentC->id)
        ->where('category', 'rank_improvement')
        ->whereNull('deleted_at')
        ->count();
    expect($rankImprovementCountAfter)->toBe(0);
});

// ============================================================================
// PROPORTIONAL CLEANUP REGRESSION TESTS
// ============================================================================

it('partial rollback keeps proportional improvement records', function () {
    // Student C jumps from rank 3 to rank 1 by gaining 50 XP (60 → 110)
    $record1 = Record::create([
        'student_id' => $this->studentC->id,
        'points' => 25,
        'xp_points' => 25,
        'category' => 'quran',
        'date' => now(),
    ]);

    $record2 = Record::create([
        'student_id' => $this->studentC->id,
        'points' => 25,
        'xp_points' => 25,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->studentC->refresh();
    expect($this->studentC->xp)->toEqual(110);
    expect($this->studentC->system_wide_rank)->toBe(1);

    // Verify rank_improvement records were created (two steps: rank 3→2 and rank 2→1 = 10+10 = 20 total)
    $improvements = Record::where('student_id', $this->studentC->id)
        ->where('category', 'rank_improvement')
        ->whereNull('deleted_at')
        ->get();
    expect($improvements->count())->toBe(2);
    expect($improvements->sum('points'))->toBe(20);

    // Both A and B should have rank_penalty records
    expect(Record::where('student_id', $this->studentA->id)
        ->where('category', 'rank_penalty')
        ->whereNull('deleted_at')
        ->count())->toBe(1);
    expect(Record::where('student_id', $this->studentB->id)
        ->where('category', 'rank_penalty')
        ->whereNull('deleted_at')
        ->count())->toBe(1);

    // Delete ONE record — C drops from 110 to 85 XP, should be rank 2 (still ahead of B at 80)
    $record1->delete();

    $this->studentC->refresh();
    $this->studentA->refresh();
    $this->studentB->refresh();

    expect($this->studentC->xp)->toEqual(85);
    expect($this->studentA->system_wide_rank)->toBe(1); // 100 XP
    expect($this->studentC->system_wide_rank)->toBe(2); // 85 XP
    expect($this->studentB->system_wide_rank)->toBe(3); // 80 XP

    // CRITICAL: C should still have 1 rank_improvement for the remaining gain (rank 3 → 2 = 10 coins)
    $remainingImprovement = Record::where('student_id', $this->studentC->id)
        ->where('category', 'rank_improvement')
        ->whereNull('deleted_at')
        ->first();
    expect($remainingImprovement)->not->toBeNull();
    expect($remainingImprovement->points)->toBe(10); // 1 rank * 10

    // B's penalty should be removed (C no longer surpasses A)
    // Only B should still have a penalty (C still surpasses B)
    expect(Record::where('student_id', $this->studentA->id)
        ->where('category', 'rank_penalty')
        ->whereNull('deleted_at')
        ->count())->toBe(0);
    expect(Record::where('student_id', $this->studentB->id)
        ->where('category', 'rank_penalty')
        ->whereNull('deleted_at')
        ->count())->toBe(1);
});

it('complete rollback removes all improvement records', function () {
    // Student C jumps from rank 3 to rank 1 by gaining 50 XP (60 → 110)
    $record = Record::create([
        'student_id' => $this->studentC->id,
        'points' => 50,
        'xp_points' => 50,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->studentC->refresh();
    expect($this->studentC->system_wide_rank)->toBe(1);

    // Verify rank_improvement exists
    expect(Record::where('student_id', $this->studentC->id)
        ->where('category', 'rank_improvement')
        ->whereNull('deleted_at')
        ->count())->toBe(1);

    // Delete the record — C drops back to rank 3 (60 XP)
    $record->delete();

    $this->studentC->refresh();
    expect($this->studentC->system_wide_rank)->toBe(3);

    // All rank_improvement records should be gone
    expect(Record::where('student_id', $this->studentC->id)
        ->where('category', 'rank_improvement')
        ->whereNull('deleted_at')
        ->count())->toBe(0);

    // All rank_penalty records for this student should be gone
    expect(Record::where('category', 'rank_penalty')
        ->where('details', 'like', "%student #{$this->studentC->id}%")
        ->whereNull('deleted_at')
        ->count())->toBe(0);
});

it('multiple improvement events are consolidated on partial rollback', function () {
    // Student C gains XP in two steps: rank 3 → 2, then rank 2 → 1
    // Step 1: C gains 25 XP (60 → 85), surpasses B (80), goes from rank 3 to rank 2
    $record1 = Record::create([
        'student_id' => $this->studentC->id,
        'points' => 25,
        'xp_points' => 25,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->studentC->refresh();
    expect($this->studentC->system_wide_rank)->toBe(2);

    // Step 2: C gains 25 more XP (85 → 110), surpasses A (100), goes from rank 2 to rank 1
    $record2 = Record::create([
        'student_id' => $this->studentC->id,
        'points' => 25,
        'xp_points' => 25,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->studentC->refresh();
    expect($this->studentC->system_wide_rank)->toBe(1);

    // C should have 2 rank_improvement records (one per step)
    $improvements = Record::where('student_id', $this->studentC->id)
        ->where('category', 'rank_improvement')
        ->whereNull('deleted_at')
        ->get();
    expect($improvements->count())->toBe(2);

    // Delete record2 — C drops from 110 to 85 XP, should be rank 2
    $record2->delete();

    $this->studentC->refresh();
    $this->studentA->refresh();
    $this->studentB->refresh();

    expect($this->studentC->xp)->toEqual(85);
    expect($this->studentA->system_wide_rank)->toBe(1);
    expect($this->studentC->system_wide_rank)->toBe(2);
    expect($this->studentB->system_wide_rank)->toBe(3);

    // CRITICAL: After consolidation, C should have exactly 1 rank_improvement
    // reflecting the net improvement from base rank 3 to current rank 2 = 10 coins
    $consolidated = Record::where('student_id', $this->studentC->id)
        ->where('category', 'rank_improvement')
        ->whereNull('deleted_at')
        ->get();
    expect($consolidated->count())->toBe(1);
    expect($consolidated->first()->points)->toBe(10);
    expect($consolidated->first()->details)->toContain('from 3 to 2');
});

it('student surpassed by another keeps all improvement points', function () {
    // Student C jumps from rank 3 to rank 1 by gaining 50 XP (60 → 110)
    Record::create([
        'student_id' => $this->studentC->id,
        'points' => 50,
        'xp_points' => 50,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->studentC->refresh();
    expect($this->studentC->system_wide_rank)->toBe(1);

    $improvementBefore = Record::where('student_id', $this->studentC->id)
        ->where('category', 'rank_improvement')
        ->whereNull('deleted_at')
        ->first();
    expect($improvementBefore->points)->toBe(20); // 2 ranks * 10

    // Now Student A gains enough XP to surpass C (100 → 120)
    Record::create([
        'student_id' => $this->studentA->id,
        'points' => 20,
        'xp_points' => 20,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->studentC->refresh();
    $this->studentA->refresh();
    $this->studentB->refresh();

    // A should be rank 1 (120 XP), C rank 2 (110 XP), B rank 3 (80 XP)
    expect($this->studentA->system_wide_rank)->toBe(1);
    expect($this->studentC->system_wide_rank)->toBe(2);
    expect($this->studentB->system_wide_rank)->toBe(3);

    // CRITICAL: C should KEEP their rank_improvement record intact
    // When another student surpasses C via their own achievement, the bulk recalculation
    // (recalculateAllSystemWideRankings with withRewards=false) updates ranks without
    // triggering cleanup. C's improvement records are preserved.
    $improvementAfter = Record::where('student_id', $this->studentC->id)
        ->where('category', 'rank_improvement')
        ->whereNull('deleted_at')
        ->get();

    // C keeps the original 20 coins (rank 3 → 1 improvement is unchanged)
    expect($improvementAfter->count())->toBe(1);
    expect($improvementAfter->sum('points'))->toBe(20);

    // C should also have a rank_penalty for being surpassed by A
    $penaltyForC = Record::where('student_id', $this->studentC->id)
        ->where('category', 'rank_penalty')
        ->whereNull('deleted_at')
        ->count();
    expect($penaltyForC)->toBe(1);
});
