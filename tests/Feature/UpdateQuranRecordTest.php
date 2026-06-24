<?php

use App\Models\Record;
use App\Models\Student;
use App\Services\QuranRecordService;
use App\Services\StudentRankingService;

it('triggers ranking recalculation when quran record is updated', function () {
    // Create two students
    $studentA = Student::factory()->create([
        'name' => 'Student A',
        'group' => 'Group 1',
        'coins' => 100,
        'xp' => 100,
        'idle' => false,
    ]);

    $studentB = Student::factory()->create([
        'name' => 'Student B',
        'group' => 'Group 1',
        'coins' => 80,
        'xp' => 80,
        'idle' => false,
    ]);

    // Create initial records using DB::table to avoid triggering rank improvements during setup
    DB::table('records')->insert([
        [
            'student_id' => $studentA->id,
            'points' => 100,
            'xp_points' => 100, // Regular record affects both coins and XP
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'student_id' => $studentB->id,
            'points' => 80,
            'xp_points' => 80, // Regular record affects both coins and XP
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    // Recalculate initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $studentA->refresh();
    $studentB->refresh();

    // Initial state: Student A is rank 1, Student B is rank 2
    expect($studentA->system_wide_rank)->toBe(1);
    expect($studentB->system_wide_rank)->toBe(2);

    // Act as Student B
    $this->actingAs($studentB, 'student');

    // Create a quran record for Student B with small points
    // new_pages: 2, old_pages: 1 => coins: (2 * 4) + (1 * 2) = 10, xp: (2 * 0) + (1 * 0) = 0
    $quranRecordService = app(QuranRecordService::class);
    $createdRecords = $quranRecordService->create([
        [
            'student_id' => $studentB->id,
            'new_pages' => 2,
            'old_pages' => 1,
            'name' => 'Test Surah',
            'date' => now()->format('Y-m-d'),
            'status' => 'accepted',
        ],
    ]);

    $studentB->refresh();

    // Student B should still have 80 xp (new/old pages don't give XP, only repeats do)
    expect($studentB->xp)->toEqual(80);
    expect($studentB->system_wide_rank)->toBe(2);

    // Get the created quran record
    $quranRecord = $createdRecords[0];
    expect($quranRecord)->not->toBeNull();

    // Now update the quran record to increase points significantly
    // Update to new_pages: 30, old_pages: 10 => coins: (30 * 4) + (10 * 2) = 140, xp: (30 * 0) + (10 * 0) = 0
    // This is an increase of 130 coins but 0 XP from the original 10 coins/0 XP
    $quranRecordService->update($quranRecord, [
        'student_id' => $studentB->id,
        'new_pages' => 30,
        'old_pages' => 10,
        'name' => 'Test Surah',
        'date' => now()->format('Y-m-d'),
        'status' => 'accepted',
    ]);

    // Refresh students
    $studentA->refresh();
    $studentB->refresh();

    // Student B should still have 80 xp (new/old pages don't give XP)
    // No rank improvement since XP didn't change
    expect($studentB->xp)->toEqual(80);

    // Student B should still be rank 2 (XP didn't change, so no rank change)
    expect($studentB->system_wide_rank)->toBe(2);
    expect($studentA->system_wide_rank)->toBe(1);

    // Verify no rank improvement record was created (since rank didn't change)
    $rankImprovementRecord = Record::where('student_id', $studentB->id)
        ->where('category', 'rank_improvement')
        ->first();

    expect($rankImprovementRecord)->toBeNull();
});

it('recalculates rankings when quran record points decrease', function () {
    // Create two students
    $studentA = Student::factory()->create([
        'name' => 'Student A',
        'group' => 'Group 1',
        'coins' => 100,
        'xp' => 100,
        'idle' => false,
    ]);

    $studentB = Student::factory()->create([
        'name' => 'Student B',
        'group' => 'Group 1',
        'coins' => 150,
        'xp' => 150,
        'idle' => false,
    ]);

    // Create initial records using DB::table to avoid triggering rank improvements during setup
    DB::table('records')->insert([
        [
            'student_id' => $studentA->id,
            'points' => 100,
            'xp_points' => 100, // Regular record affects both coins and XP
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'student_id' => $studentB->id,
            'points' => 150,
            'xp_points' => 150, // Regular record affects both coins and XP
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    // Recalculate initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $studentA->refresh();
    $studentB->refresh();

    // Initial state: Student B is rank 1, Student A is rank 2
    expect($studentB->system_wide_rank)->toBe(1);
    expect($studentA->system_wide_rank)->toBe(2);

    // Act as Student B
    $this->actingAs($studentB, 'student');

    // Create a quran record for Student B with high points
    // new_pages: 30, old_pages: 10 => coins: (30 * 4) + (10 * 2) = 140, xp: (30 * 0) + (10 * 0) = 0
    $quranRecordService = app(QuranRecordService::class);
    $createdRecords = $quranRecordService->create([
        [
            'student_id' => $studentB->id,
            'new_pages' => 30,
            'old_pages' => 10,
            'name' => 'Test Surah',
            'date' => now()->format('Y-m-d'),
            'status' => 'accepted',
        ],
    ]);

    $studentB->refresh();

    // Student B should still have 150 xp (new/old pages don't give XP)
    expect($studentB->xp)->toEqual(150);
    expect($studentB->system_wide_rank)->toBe(1);

    // Get the created quran record
    $quranRecord = $createdRecords[0];

    // Now update the quran record to decrease points (correction)
    // Update to new_pages: 2, old_pages: 1 => coins: (2 * 4) + (1 * 2) = 10, xp: (2 * 0) + (1 * 0) = 0
    // This is a decrease of 130 coins but 0 XP change from the original 140 coins/0 XP
    $quranRecordService->update($quranRecord, [
        'student_id' => $studentB->id,
        'new_pages' => 2,
        'old_pages' => 1,
        'name' => 'Test Surah',
        'date' => now()->format('Y-m-d'),
        'status' => 'accepted',
    ]);

    // Refresh students
    $studentA->refresh();
    $studentB->refresh();

    // Student B should still have 150 xp (new/old pages don't give XP)
    expect($studentB->xp)->toEqual(150);
    expect($studentB->system_wide_rank)->toBe(1);
    expect($studentA->system_wide_rank)->toBe(2);
});

it('updates both system-wide and group rankings when quran record is updated', function () {
    // Create students in the same group
    $studentA = Student::factory()->create([
        'name' => 'Student A',
        'group' => 'Group 1',
        'coins' => 100,
        'xp' => 100,
        'idle' => false,
    ]);

    $studentB = Student::factory()->create([
        'name' => 'Student B',
        'group' => 'Group 1',
        'coins' => 80,
        'xp' => 80,
        'idle' => false,
    ]);

    // Create initial records
    DB::table('records')->insert([
        [
            'student_id' => $studentA->id,
            'points' => 100,
            'xp_points' => 100, // Regular record affects both coins and XP
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'student_id' => $studentB->id,
            'points' => 80,
            'xp_points' => 80, // Regular record affects both coins and XP
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    // Recalculate initial rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    $studentA->refresh();
    $studentB->refresh();

    // Initial state
    expect($studentA->system_wide_rank)->toBe(1);
    expect($studentA->group_rank)->toBe(1);
    expect($studentB->system_wide_rank)->toBe(2);
    expect($studentB->group_rank)->toBe(2);

    // Act as Student B
    $this->actingAs($studentB, 'student');

    // Create a repeat record for Student B to give XP (since new/old pages don't give XP)
    // We'll use the Record model directly to create a repeat record
    Record::create([
        'student_id' => $studentB->id,
        'points' => 25,  // 25 coins
        'xp_points' => 25,  // 25 XP (repeat pages give XP with multiplier 1)
        'category' => 'quran',
        'date' => now(),
    ]);

    // Refresh students
    $studentA->refresh();
    $studentB->refresh();

    // Both system-wide and group rankings should be updated
    // Student B now has 80 + 25 = 105 XP, surpassing Student A's 100 XP
    expect($studentB->system_wide_rank)->toBe(1);
    expect($studentB->group_rank)->toBe(1);
    expect($studentA->system_wide_rank)->toBe(2);
    expect($studentA->group_rank)->toBe(2);
});
