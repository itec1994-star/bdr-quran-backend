<?php

use App\Models\Record;
use App\Models\Student;
use App\Services\StudentRankingService;

beforeEach(function () {
    // Create students with different coins and xp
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
        'group' => 'Group 2',
        'coins' => 120,
        'xp' => 120,
        'idle' => false,
    ]);

    $this->studentD = Student::factory()->create([
        'name' => 'Student D',
        'group' => 'Group 2',
        'coins' => 90,
        'xp' => 90,
        'idle' => false,
    ]);

    // Create initial records using DB::table to avoid triggering rank improvements during setup
    // Use 'quran' category with xp_points so recalculateXp() produces the correct XP values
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
            'points' => 120,
            'xp_points' => 120,
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'student_id' => $this->studentD->id,
            'points' => 90,
            'xp_points' => 90,
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);
});

it('calculates system-wide rankings correctly', function () {
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentA->refresh();
    $this->studentB->refresh();
    $this->studentC->refresh();
    $this->studentD->refresh();

    // Expected system-wide rankings based on xp:
    // Student C: 120 xp -> Rank 1
    // Student A: 100 xp -> Rank 2
    // Student D: 90 xp -> Rank 3
    // Student B: 80 xp -> Rank 4

    expect($this->studentC->system_wide_rank)->toBe(1);
    expect($this->studentA->system_wide_rank)->toBe(2);
    expect($this->studentD->system_wide_rank)->toBe(3);
    expect($this->studentB->system_wide_rank)->toBe(4);
});

it('calculates group rankings correctly', function () {
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentA->refresh();
    $this->studentB->refresh();
    $this->studentC->refresh();
    $this->studentD->refresh();

    // Group 1: Student A (100) -> Rank 1, Student B (80) -> Rank 2
    expect($this->studentA->group_rank)->toBe(1);
    expect($this->studentB->group_rank)->toBe(2);

    // Group 2: Student C (120) -> Rank 1, Student D (90) -> Rank 2
    expect($this->studentC->group_rank)->toBe(1);
    expect($this->studentD->group_rank)->toBe(2);
});

it('handles tie-breaking correctly with same xp', function () {
    // Create two students with same xp
    $student1 = Student::factory()->create([
        'name' => 'Student 1',
        'group' => 'Group 1',
        'coins' => 100,
        'xp' => 100,
        'idle' => false,
    ]);

    $student2 = Student::factory()->create([
        'name' => 'Student 2',
        'group' => 'Group 1',
        'coins' => 100,
        'xp' => 100,
        'idle' => false,
    ]);

    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $student1->refresh();
    $student2->refresh();

    // Both should have the same rank, with lower ID getting the rank first
    expect($student1->system_wide_rank)->toBe($student2->system_wide_rank);
});

it('excludes idle students from rankings', function () {
    $idleStudent = Student::factory()->create([
        'name' => 'Idle Student',
        'group' => 'Group 1',
        'coins' => 200,
        'xp' => 200,
        'idle' => true,
    ]);

    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentA->refresh();
    $idleStudent->refresh();

    // Idle student should not have a rank
    expect($idleStudent->system_wide_rank)->toBeNull();

    // Student A should still be ranked without considering idle student
    expect($this->studentA->system_wide_rank)->toBeGreaterThan(0);
});

it('updates rankings when a record is created', function () {
    // Initial ranking
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentB->refresh();
    $initialRank = $this->studentB->system_wide_rank; // Should be rank 4

    // Create a record that gives Student B more points (use quran category so it affects xp)
    Record::create([
        'student_id' => $this->studentB->id,
        'points' => 50,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->studentB->refresh();

    // Student B should now have better ranking
    // With 130 xp (80 + 50), Student B moves from rank 4 to rank 1 (surpassing D, A, and C)
    // This is a 3-rank improvement, so they get 30 rank improvement coins (3 * 10)
    // XP: 80 + 50 = 130 (rank improvement doesn't affect XP)
    // Coins: 80 + 50 + 30 = 160 (includes rank improvement reward)
    expect($this->studentB->xp)->toEqual(130);
    expect($this->studentB->coins)->toBe(160);
    expect($this->studentB->system_wide_rank)->toBe(1);
    expect($this->studentB->system_wide_rank)->toBeLessThan($initialRank);

    // Verify rank improvement record was created
    $rankImprovementRecord = Record::where('student_id', $this->studentB->id)
        ->where('category', 'rank_improvement')
        ->first();
    expect($rankImprovementRecord)->not->toBeNull();
    expect($rankImprovementRecord->points)->toBe(30);
});

it('does not affect rankings when coins are redeemed (negative record)', function () {
    // Set initial state
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentA->refresh();
    $initialSystemRank = $this->studentA->system_wide_rank;
    $initialGroupRank = $this->studentA->group_rank;
    $initialXp = $this->studentA->xp;

    // Create a negative record (redemption category)
    Record::create([
        'student_id' => $this->studentA->id,
        'points' => -50,
        'category' => 'redemption',
        'date' => now(),
    ]);

    $this->studentA->refresh();

    // Rankings should remain the same because xp didn't change
    expect($this->studentA->xp)->toEqual($initialXp);
    expect($this->studentA->system_wide_rank)->toBe($initialSystemRank);
    expect($this->studentA->group_rank)->toBe($initialGroupRank);

    // But coins should be reduced
    expect($this->studentA->coins)->toBe(50);
});

it('decreases xp when quran records are deleted (corrections)', function () {
    // Set initial state
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentA->refresh();
    $initialXp = $this->studentA->xp;

    // Create a negative record in 'quran' category (simulating deletion/correction)
    Record::create([
        'student_id' => $this->studentA->id,
        'points' => -20,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->studentA->refresh();

    // xp should decrease because this is a correction, not a redemption
    expect($this->studentA->xp)->toEqual($initialXp - 20);
    expect($this->studentA->coins)->toBe(80); // 100 - 20
});

it('recalculates rankings for specific student efficiently', function () {
    $rankingService = app(StudentRankingService::class);

    // Initial calculation
    $rankingService->recalculateAll();

    $this->studentB->refresh();
    $initialRank = $this->studentB->system_wide_rank;

    // Update only Student B's ranking
    $this->studentB->xp = 150;
    $this->studentB->save();

    $rankingService->recalculateForStudent($this->studentB->id);

    $this->studentB->refresh();

    // Student B should now have a better rank
    expect($this->studentB->system_wide_rank)->toBeLessThan($initialRank);
});

it('returns ranking data in student profile API', function () {
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->actingAs($this->studentA, 'student');

    $response = $this->get(route('student.profile', ['student' => $this->studentA->id]));

    $response->assertStatus(200);
    $response->assertJsonStructure([
        'system_wide_rank',
        'group_rank',
    ]);

    $data = $response->json();
    expect($data['system_wide_rank'])->toBeInt();
    expect($data['group_rank'])->toBeInt();
});

it('handles record updates correctly for xp (non-bonus category)', function () {
    // Create a record in a category that affects xp
    $record = Record::create([
        'student_id' => $this->studentA->id,
        'points' => 20,
        'xp_points' => 20,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->studentA->refresh();
    $xpAfterCreate = $this->studentA->xp;

    // Update the record with higher points and xp_points explicitly
    $record->update([
        'student_id' => $this->studentA->id,
        'points' => 30,
        'xp_points' => 30,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->studentA->refresh();

    // xp should increase by the difference (10)
    expect($this->studentA->xp)->toEqual($xpAfterCreate + 10);
});

it('does not change xp when bonus record points change', function () {
    // Create a bonus record
    $record = Record::create([
        'student_id' => $this->studentA->id,
        'points' => 30,
        'category' => 'bonus',
        'date' => now(),
    ]);

    $this->studentA->refresh();
    $xpAfterCreate = $this->studentA->xp;

    // Update the record with lower points (simulating a correction)
    $record->update([
        'student_id' => $this->studentA->id,
        'points' => 20,
        'category' => 'bonus',
        'date' => now(),
    ]);

    $this->studentA->refresh();

    // xp should NOT change because bonus doesn't affect xp
    expect($this->studentA->xp)->toEqual($xpAfterCreate);
});

it('does not decrease xp when redemption record is created', function () {
    $this->studentA->refresh();
    $initialXp = $this->studentA->xp;
    $initialCoins = $this->studentA->coins;

    // Create a redemption record (negative points)
    Record::create([
        'student_id' => $this->studentA->id,
        'points' => -30,
        'category' => 'redemption',
        'date' => now(),
    ]);

    $this->studentA->refresh();

    // xp should NOT change for redemptions
    expect($this->studentA->xp)->toEqual($initialXp);
    // But coins should decrease
    expect($this->studentA->coins)->toBe($initialCoins - 30);
});

it('awards points when student rank improves', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentB->refresh();
    $initialRank = $this->studentB->system_wide_rank; // Should be rank 4
    $initialCoins = $this->studentB->coins; // 80
    $initialXp = $this->studentB->xp; // 80

    // Give Student B enough points to jump 2 ranks (from rank 4 to rank 2)
    // Student B needs to surpass Student D (90) and Student A (100)
    // Use quran category so it affects xp
    Record::create([
        'student_id' => $this->studentB->id,
        'points' => 25, // Now has 105 xp
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->studentB->refresh();

    // After getting 25 points, Student B has 105 xp and moves from rank 4 to rank 2
    // Then gets +20 rank improvement reward (2 ranks * 10) in coins only
    // XP remains at 105 (rank improvement doesn't affect XP)
    expect($this->studentB->system_wide_rank)->toBe(2);

    // Check that rank improvement record was created
    $rankImprovementRecord = Record::where('student_id', $this->studentB->id)
        ->where('category', 'rank_improvement')
        ->first();

    expect($rankImprovementRecord)->not->toBeNull();
    expect($rankImprovementRecord->points)->toBe(20); // 2 ranks * 10 points
    expect($rankImprovementRecord->details)->toContain('Rank improved from 4 to 2');

    // Total coins should include the original 80 + 25 quran + 20 rank improvement
    expect($this->studentB->coins)->toBe(125);
    // XP should only include the quran points, not rank improvement
    expect($this->studentB->xp)->toEqual(105);
});

it('deducts points from surpassed students', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentD->refresh();
    $this->studentA->refresh();
    $initialCoinsD = $this->studentD->coins; // 90
    $initialCoinsA = $this->studentA->coins; // 100
    $initialXpD = $this->studentD->xp; // 90
    $initialXpA = $this->studentA->xp; // 100

    // Give Student B enough points to surpass both D and A (use quran category so it affects xp)
    Record::create([
        'student_id' => $this->studentB->id,
        'points' => 25, // Now has 105 total
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->studentD->refresh();
    $this->studentA->refresh();

    // Check that rank penalty records were created for surpassed students
    $penaltyRecordD = Record::where('student_id', $this->studentD->id)
        ->where('category', 'rank_penalty')
        ->first();

    $penaltyRecordA = Record::where('student_id', $this->studentA->id)
        ->where('category', 'rank_penalty')
        ->first();

    expect($penaltyRecordD)->not->toBeNull();
    expect($penaltyRecordD->points)->toBe(-2);
    expect($penaltyRecordD->details)->toContain('Surpassed by student');

    expect($penaltyRecordA)->not->toBeNull();
    expect($penaltyRecordA->points)->toBe(-2);

    // Coins should be reduced by 2 for each surpassed student
    expect($this->studentD->coins)->toBe($initialCoinsD - 2);
    expect($this->studentA->coins)->toBe($initialCoinsA - 2);

    // XP should NOT be affected by rank penalties (only coins are affected)
    expect($this->studentD->xp)->toEqual($initialXpD);
    expect($this->studentA->xp)->toEqual($initialXpA);
});

it('does not trigger rank recalculation for rank-related records', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    // Manually create a rank improvement record
    Record::query()->create([
        'student_id' => $this->studentA->id,
        'points' => 10,
        'category' => 'rank_improvement',
        'date' => now(),
        'details' => 'Test rank improvement',
    ]);

    // This should not trigger another rank recalculation
    // If it did, we'd get into an infinite loop

    $this->studentA->refresh();

    // Student should have the points but no additional rank improvement records
    $rankImprovementRecords = Record::where('student_id', $this->studentA->id)
        ->where('category', 'rank_improvement')
        ->get();

    expect($rankImprovementRecords->count())->toBe(1);
});

it('handles multiple students improving ranks simultaneously', function () {
    // Create a fifth student with very low coins
    $studentE = Student::factory()->create([
        'name' => 'Student E',
        'group' => 'Group 1',
        'coins' => 0,
        'xp' => 0,
        'idle' => false,
    ]);

    Record::create([
        'student_id' => $studentE->id,
        'points' => 50,
        'category' => 'quran',
        'date' => now(),
    ]);

    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $studentE->refresh();
    $initialRankE = $studentE->system_wide_rank; // Should be rank 5

    // Give Student E a huge boost to jump to rank 1 (use quran category so it affects xp)
    Record::create([
        'student_id' => $studentE->id,
        'points' => 100, // Now has 150 total
        'category' => 'quran',
        'date' => now(),
    ]);

    $studentE->refresh();

    // Student E should now be rank 1 (jumped 4 ranks)
    expect($studentE->system_wide_rank)->toBe(1);

    // Check rank improvement record
    $rankImprovementRecord = Record::where('student_id', $studentE->id)
        ->where('category', 'rank_improvement')
        ->first();

    expect($rankImprovementRecord)->not->toBeNull();
    expect($rankImprovementRecord->points)->toBe(40); // 4 ranks * 10 points

    // All 4 students who were surpassed should have penalty records
    $penaltyRecords = Record::where('category', 'rank_penalty')
        ->where('details', 'like', "%student #{$studentE->id}%")
        ->get();

    expect($penaltyRecords->count())->toBe(4);
});

// ============================================================================
// TESTS FOR RECORD DELETION RANKING RECALCULATION
// ============================================================================

it('recalculates rankings when a record is deleted', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentB->refresh();
    $this->studentD->refresh();

    // Student B is rank 4, Student D is rank 3
    expect($this->studentB->system_wide_rank)->toBe(4);
    expect($this->studentD->system_wide_rank)->toBe(3);

    // Give Student B extra points to move ahead of Student D (use quran category so it affects xp)
    // Student B: 80 xp, Student D: 90 xp
    // We need to give Student B at least 11 points to surpass Student D
    $record = Record::create([
        'student_id' => $this->studentB->id,
        'points' => 20,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->studentB->refresh();
    $this->studentD->refresh();
    $this->studentA->refresh();
    $this->studentC->refresh();

    // After getting 20 points, Student B has 100 xp and moves from rank 4 to rank 2
    // Then gets +10 rank improvement reward in coins only (not XP)
    // Rankings based on XP (since rank improvement doesn't affect XP):
    // Student C: 120 xp -> Rank 1
    // Student A: 100 xp -> Rank 2 (tied with B, same XP)
    // Student B: 100 xp -> Rank 2 (tied with A, same XP)
    // Student D: 90 xp -> Rank 4
    expect($this->studentC->system_wide_rank)->toBe(1);
    expect($this->studentA->system_wide_rank)->toBe(2);
    expect($this->studentB->system_wide_rank)->toBe(2);
    expect($this->studentD->system_wide_rank)->toBe(4);

    $studentBCoins = $this->studentB->coins;
    $studentBXp = $this->studentB->xp;

    // Now delete the record
    $record->delete();

    $this->studentB->refresh();
    $this->studentD->refresh();
    $this->studentA->refresh();
    $this->studentC->refresh();

    // After deleting the 20-point record, Student B has 80 xp (100 - 20)
    // Student B's rank worsens from rank 2 to rank 4
    // The rank_improvement record (+10 coins) should be deleted due to rank worsening
    // Verify that rankings are recalculated correctly
    // Student C: 120 xp -> Rank 1
    // Student A: 100 xp -> Rank 2
    // Student D: 90 xp -> Rank 3
    // Student B: 80 xp -> Rank 4
    expect($this->studentC->system_wide_rank)->toBe(1);
    expect($this->studentA->system_wide_rank)->toBe(2);
    expect($this->studentD->system_wide_rank)->toBe(3);
    expect($this->studentB->system_wide_rank)->toBe(4);

    // Student B's coins and xp should be reduced by:
    // - The deleted record points (20)
    // - The rank_improvement record that was cleaned up (10)
    expect($this->studentB->coins)->toBe($studentBCoins - 20 - 10);
    expect($this->studentB->xp)->toEqual($studentBXp - 20);
});

it('does not award rank improvement rewards when record is deleted', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentB->refresh();

    // Give Student B extra points to improve rank
    $record = Record::create([
        'student_id' => $this->studentB->id,
        'points' => 25,
        'category' => 'bonus',
        'date' => now(),
    ]);

    $this->studentB->refresh();
    $initialRankImprovementCount = Record::where('student_id', $this->studentB->id)
        ->where('category', 'rank_improvement')
        ->count();

    // Delete the record (this will cause rank to drop)
    $record->delete();

    $this->studentB->refresh();

    // No new rank improvement records should be created from deletion
    $finalRankImprovementCount = Record::where('student_id', $this->studentB->id)
        ->where('category', 'rank_improvement')
        ->count();

    expect($finalRankImprovementCount)->toBe($initialRankImprovementCount);

    // Also check that no rank penalty records were created
    $rankPenaltyCount = Record::where('category', 'rank_penalty')
        ->where('created_at', '>', $record->created_at)
        ->count();

    expect($rankPenaltyCount)->toBe(0);
});

it('handles deletion of negative records correctly (non-bonus category)', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentA->refresh();
    $initialXp = $this->studentA->xp;

    // Create a negative record (non-redemption, non-bonus)
    $record = Record::create([
        'student_id' => $this->studentA->id,
        'points' => -20,
        'category' => 'quran', // Negative quran (correction)
        'date' => now(),
    ]);

    $this->studentA->refresh();
    expect($this->studentA->xp)->toEqual($initialXp - 20);

    // Delete the negative record
    $record->delete();

    $this->studentA->refresh();

    // xp should be restored
    expect($this->studentA->xp)->toEqual($initialXp);
});

it('handles deletion of redemption records correctly', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentA->refresh();
    $initialXp = $this->studentA->xp;
    $initialCoins = $this->studentA->coins;

    // Create a redemption record (negative points)
    $record = Record::create([
        'student_id' => $this->studentA->id,
        'points' => -30,
        'category' => 'redemption',
        'date' => now(),
    ]);

    $this->studentA->refresh();

    // Coins should decrease but xp should NOT change
    expect($this->studentA->coins)->toBe($initialCoins - 30);
    expect($this->studentA->xp)->toEqual($initialXp);

    // Delete the redemption record
    $record->delete();

    $this->studentA->refresh();

    // Coins should be restored, xp should still be unchanged
    expect($this->studentA->coins)->toBe($initialCoins);
    expect($this->studentA->xp)->toEqual($initialXp);
});

// ============================================================================
// TESTS FOR STUDENT IDLE STATUS CHANGE RANKING RECALCULATION
// ============================================================================

it('recalculates rankings when student becomes idle', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentA->refresh();
    $this->studentB->refresh();
    $this->studentC->refresh();
    $this->studentD->refresh();

    // Initial ranks: C(1), A(2), D(3), B(4)
    expect($this->studentC->system_wide_rank)->toBe(1);
    expect($this->studentA->system_wide_rank)->toBe(2);
    expect($this->studentD->system_wide_rank)->toBe(3);
    expect($this->studentB->system_wide_rank)->toBe(4);

    // Mark Student A as idle
    $this->studentA->update(['idle' => true]);

    $this->studentA->refresh();
    $this->studentB->refresh();
    $this->studentC->refresh();
    $this->studentD->refresh();

    // Student A should have no rank (null)
    expect($this->studentA->system_wide_rank)->toBeNull();

    // Other students should shift up: C(1), D(2), B(3)
    expect($this->studentC->system_wide_rank)->toBe(1);
    expect($this->studentD->system_wide_rank)->toBe(2);
    expect($this->studentB->system_wide_rank)->toBe(3);
});

it('recalculates rankings when idle student becomes active', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    // Create an idle student with high xp
    $idleStudent = Student::factory()->create([
        'name' => 'Idle Student',
        'group' => 'Group 1',
        'coins' => 150,
        'xp' => 150,
        'idle' => true,
    ]);

    DB::table('records')->insert([
        'student_id' => $idleStudent->id,
        'points' => 150,
        'xp_points' => 150,
        'category' => 'quran',
        'date' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->studentC->refresh();
    $initialRankC = $this->studentC->system_wide_rank; // Should be 1

    // Activate the idle student
    $idleStudent->update(['idle' => false]);

    $idleStudent->refresh();
    $this->studentC->refresh();

    // Idle student should now have rank 1 (highest xp)
    expect($idleStudent->system_wide_rank)->toBe(1);

    // Student C should be pushed to rank 2
    expect($this->studentC->system_wide_rank)->toBe(2);
});

it('does not award rank improvement rewards when student becomes idle', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentB->refresh();
    $this->studentD->refresh();

    $initialRankImprovementCount = Record::where('category', 'rank_improvement')->count();

    // Mark Student A as idle (this will cause B and D to move up in rank)
    $this->studentA->update(['idle' => true]);

    $this->studentB->refresh();
    $this->studentD->refresh();

    // No new rank improvement records should be created
    $finalRankImprovementCount = Record::where('category', 'rank_improvement')->count();
    expect($finalRankImprovementCount)->toBe($initialRankImprovementCount);

    // No rank penalty records should be created
    $rankPenaltyCount = Record::where('category', 'rank_penalty')->count();
    expect($rankPenaltyCount)->toBe(0);
});

it('does not award rank improvement rewards when idle student becomes active', function () {
    // Create an idle student with high coins
    $idleStudent = Student::factory()->create([
        'name' => 'Idle Student',
        'group' => 'Group 1',
        'coins' => 150,
        'xp' => 150,
        'idle' => true,
    ]);

    DB::table('records')->insert([
        'student_id' => $idleStudent->id,
        'points' => 150,
        'xp_points' => 150,
        'category' => 'quran',
        'date' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $initialRankImprovementCount = Record::where('category', 'rank_improvement')->count();

    // Activate the idle student (this will cause others to drop in rank)
    $idleStudent->update(['idle' => false]);

    // No new rank improvement records should be created
    $finalRankImprovementCount = Record::where('category', 'rank_improvement')->count();
    expect($finalRankImprovementCount)->toBe($initialRankImprovementCount);

    // No rank penalty records should be created
    $rankPenaltyCount = Record::where('category', 'rank_penalty')->count();
    expect($rankPenaltyCount)->toBe(0);
});

it('updates group rankings when student becomes idle', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentA->refresh();
    $this->studentB->refresh();

    // Group 1: A(1), B(2)
    expect($this->studentA->group_rank)->toBe(1);
    expect($this->studentB->group_rank)->toBe(2);

    // Mark Student A as idle
    $this->studentA->update(['idle' => true]);

    $this->studentA->refresh();
    $this->studentB->refresh();

    // Student A should have no group rank
    expect($this->studentA->group_rank)->toBeNull();

    // Student B should now be rank 1 in the group
    expect($this->studentB->group_rank)->toBe(1);
});

// ============================================================================
// TESTS FOR STUDENT GROUP CHANGE RANKING RECALCULATION
// ============================================================================

it('recalculates group rankings when student changes groups', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentA->refresh();
    $this->studentB->refresh();
    $this->studentC->refresh();
    $this->studentD->refresh();

    // Group 1: A(1), B(2)
    expect($this->studentA->group_rank)->toBe(1);
    expect($this->studentB->group_rank)->toBe(2);

    // Group 2: C(1), D(2)
    expect($this->studentC->group_rank)->toBe(1);
    expect($this->studentD->group_rank)->toBe(2);

    // Move Student A from Group 1 to Group 2
    $this->studentA->update(['group' => 'Group 2']);

    $this->studentA->refresh();
    $this->studentB->refresh();
    $this->studentC->refresh();
    $this->studentD->refresh();

    // Group 1: B should now be rank 1 (only student in group)
    expect($this->studentB->group_rank)->toBe(1);

    // Group 2: C(1), A(2), D(3) - based on xp
    expect($this->studentC->group_rank)->toBe(1); // 120 xp
    expect($this->studentA->group_rank)->toBe(2); // 100 xp
    expect($this->studentD->group_rank)->toBe(3); // 90 xp
});

it('maintains system-wide rank when student changes groups', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentA->refresh();
    $initialSystemRank = $this->studentA->system_wide_rank; // Should be 2

    // Move Student A to Group 2
    $this->studentA->update(['group' => 'Group 2']);

    $this->studentA->refresh();

    // System-wide rank should remain the same (only group rank changes)
    expect($this->studentA->system_wide_rank)->toBe($initialSystemRank);
});

it('does not award rank improvement rewards when student changes groups', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $initialRankImprovementCount = Record::where('category', 'rank_improvement')->count();

    // Move Student A to Group 2 (this will change group ranks for multiple students)
    $this->studentA->update(['group' => 'Group 2']);

    // No new rank improvement records should be created
    $finalRankImprovementCount = Record::where('category', 'rank_improvement')->count();
    expect($finalRankImprovementCount)->toBe($initialRankImprovementCount);

    // No rank penalty records should be created
    $rankPenaltyCount = Record::where('category', 'rank_penalty')->count();
    expect($rankPenaltyCount)->toBe(0);
});

it('recalculates both old and new group rankings when student changes groups', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    // Create a third group with one student
    $studentE = Student::factory()->create([
        'name' => 'Student E',
        'group' => 'Group 3',
        'coins' => 50,
        'xp' => 50,
        'idle' => false,
    ]);

    DB::table('records')->insert([
        'student_id' => $studentE->id,
        'points' => 50,
        'xp_points' => 50,
        'category' => 'quran',
        'date' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $rankingService->recalculateAll();

    $this->studentA->refresh();
    $this->studentB->refresh();
    $studentE->refresh();

    // Group 1: A(1), B(2)
    expect($this->studentA->group_rank)->toBe(1);
    expect($this->studentB->group_rank)->toBe(2);

    // Group 3: E(1)
    expect($studentE->group_rank)->toBe(1);

    // Move Student B from Group 1 to Group 3
    $this->studentB->update(['group' => 'Group 3']);

    $this->studentA->refresh();
    $this->studentB->refresh();
    $studentE->refresh();

    // Old Group 1: A should now be rank 1 (only student)
    expect($this->studentA->group_rank)->toBe(1);

    // New Group 3: B(1), E(2) - B has 80 coins, E has 50 coins
    expect($this->studentB->group_rank)->toBe(1);
    expect($studentE->group_rank)->toBe(2);
});

it('handles group change for idle student correctly', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    // Mark Student A as idle
    $this->studentA->update(['idle' => true]);

    $this->studentA->refresh();
    expect($this->studentA->group_rank)->toBeNull();

    // Change idle student's group
    $this->studentA->update(['group' => 'Group 2']);

    $this->studentA->refresh();
    $this->studentC->refresh();
    $this->studentD->refresh();

    // Idle student should still have no rank
    expect($this->studentA->group_rank)->toBeNull();

    // Group 2 rankings should remain unchanged
    expect($this->studentC->group_rank)->toBe(1);
    expect($this->studentD->group_rank)->toBe(2);
});

// ============================================================================
// TESTS FOR STUDENT DELETION RANKING RECALCULATION
// ============================================================================

it('recalculates rankings when student is deleted', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentA->refresh();
    $this->studentB->refresh();
    $this->studentC->refresh();
    $this->studentD->refresh();

    // Initial ranks: C(1), A(2), D(3), B(4)
    expect($this->studentC->system_wide_rank)->toBe(1);
    expect($this->studentA->system_wide_rank)->toBe(2);
    expect($this->studentD->system_wide_rank)->toBe(3);
    expect($this->studentB->system_wide_rank)->toBe(4);

    // Delete Student A (rank 2)
    $this->studentA->delete();

    $this->studentB->refresh();
    $this->studentC->refresh();
    $this->studentD->refresh();

    // Remaining students should shift up: C(1), D(2), B(3)
    expect($this->studentC->system_wide_rank)->toBe(1);
    expect($this->studentD->system_wide_rank)->toBe(2);
    expect($this->studentB->system_wide_rank)->toBe(3);
});

it('does not award rank improvement rewards when student is deleted', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $initialRankImprovementCount = Record::where('category', 'rank_improvement')->count();

    // Delete Student A (this will cause B and D to move up in rank)
    $this->studentA->delete();

    // No new rank improvement records should be created
    $finalRankImprovementCount = Record::where('category', 'rank_improvement')
        ->whereNull('deleted_at')
        ->count();
    expect($finalRankImprovementCount)->toBe($initialRankImprovementCount);

    // No rank penalty records should be created
    $rankPenaltyCount = Record::where('category', 'rank_penalty')
        ->whereNull('deleted_at')
        ->count();
    expect($rankPenaltyCount)->toBe(0);
});

it('recalculates group rankings when student is deleted', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentA->refresh();
    $this->studentB->refresh();

    // Group 1: A(1), B(2)
    expect($this->studentA->group_rank)->toBe(1);
    expect($this->studentB->group_rank)->toBe(2);

    // Delete Student A
    $this->studentA->delete();

    $this->studentB->refresh();

    // Student B should now be rank 1 in the group
    expect($this->studentB->group_rank)->toBe(1);
});

it('handles deletion of top-ranked student correctly', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentC->refresh();
    expect($this->studentC->system_wide_rank)->toBe(1);

    // Delete the top-ranked student
    $this->studentC->delete();

    $this->studentA->refresh();
    $this->studentB->refresh();
    $this->studentD->refresh();

    // Student A should now be rank 1
    expect($this->studentA->system_wide_rank)->toBe(1);
    expect($this->studentD->system_wide_rank)->toBe(2);
    expect($this->studentB->system_wide_rank)->toBe(3);
});

it('handles deletion of bottom-ranked student correctly', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $this->studentB->refresh();
    expect($this->studentB->system_wide_rank)->toBe(4);

    // Delete the bottom-ranked student
    $this->studentB->delete();

    $this->studentA->refresh();
    $this->studentC->refresh();
    $this->studentD->refresh();

    // Other students' ranks should remain the same
    expect($this->studentC->system_wide_rank)->toBe(1);
    expect($this->studentA->system_wide_rank)->toBe(2);
    expect($this->studentD->system_wide_rank)->toBe(3);
});

it('handles deletion of multiple students correctly', function () {
    // Set initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    // Delete two students
    $this->studentA->delete();
    $this->studentD->delete();

    $this->studentB->refresh();
    $this->studentC->refresh();

    // Only two students remain: C(1), B(2)
    expect($this->studentC->system_wide_rank)->toBe(1);
    expect($this->studentB->system_wide_rank)->toBe(2);
});
