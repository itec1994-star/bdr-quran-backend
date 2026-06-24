<?php

use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\QuranSurah;
use App\Models\Record;
use App\Models\Repeat;
use App\Models\RepeatRecord;
use App\Models\Student;
use App\Services\StudentRankingService;
use Database\Seeders\QuranSurahSeeder;

it('stores points correctly', function () {
    $this->seed(QuranSurahSeeder::class);
    $surah = QuranSurah::find(1);
    $group = Group::factory()->create(['name' => 'test-group']);
    $student = Student::factory()->create(['group' => 'test-group']);
    $teacher = Student::factory()->create(['group' => 'test-group']);
    GroupTeacherRole::create([
        'group_id' => $group->id,
        'student_id' => $teacher->id,
        'role' => 'assistant_teacher',
    ]);
    $this->actingAs($teacher, 'student');

    $response = $this->post(route('repeat-record.store', ['student' => $student]), [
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
    $this->assertDatabaseHas(Repeat::class, [
        'name' => $surah->name,
        'repeats' => 5,
        'points' => 50,
    ]);
    $this->assertDatabaseHas(RepeatRecord::class, [
        'name' => $surah->name,
        'repeats' => 5,
    ]);
});

it('triggers ranking recalculation when repeat record is created', function () {
    $this->seed(QuranSurahSeeder::class);
    $surah = QuranSurah::find(1);

    $group1 = Group::factory()->create(['name' => 'Group 1']);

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

    // Create teacher with group access for authorization
    $teacher = Student::factory()->create(['group' => 'Group 1']);
    GroupTeacherRole::create([
        'group_id' => $group1->id,
        'student_id' => $teacher->id,
        'role' => 'assistant_teacher',
    ]);

    // Create initial records using DB::table to avoid triggering rank improvements during setup
    // Use 'quran' category with xp_points so recalculateXp() produces the correct XP values
    DB::table('records')->insert([
        [
            'student_id' => $studentA->id,
            'points' => 100,
            'xp_points' => 100,
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'student_id' => $studentB->id,
            'points' => 80,
            'xp_points' => 80,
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

    // Act as teacher and create a repeat record for Student B that gives enough points to surpass Student A
    $this->actingAs($teacher, 'student');

    // First surah in database is "البقرة 1" which has 10 pages
    // reward.repeat is 1 point per page
    // 25 repeats * 10 pages * 1 point = 250 points
    $response = $this->post(route('repeat-record.store', ['student' => $studentB]), [
        [
            'id' => -1,
            'name' => $surah->name,
            'repeats' => 25,
            'last_repeat' => now(),
            'mark' => 10,
            'method' => 'l',
            'status' => 'accepted',
        ],
    ]);

    $response->assertSuccessful();

    // Refresh students
    $studentA->refresh();
    $studentB->refresh();

    // Student B should now have 80 + 250 = 330 xp
    // Rank improvement reward (+10) only affects coins, not XP
    expect($studentB->xp)->toEqual(330);

    // Student B should now have 80 + 250 + 10 = 340 coins
    expect($studentB->coins)->toBe(340);

    // Student B should now be rank 1 (surpassing Student A who has 100)
    expect($studentB->system_wide_rank)->toBe(1);
    expect($studentA->system_wide_rank)->toBe(2);

    // Verify rank improvement record was created
    $rankImprovementRecord = Record::where('student_id', $studentB->id)
        ->where('category', 'rank_improvement')
        ->first();

    expect($rankImprovementRecord)->not->toBeNull();
    expect($rankImprovementRecord->points)->toBe(10); // 1 rank * 10 points
});

it('triggers ranking recalculation when repeat record is updated', function () {
    $this->seed(QuranSurahSeeder::class);
    $surah = QuranSurah::find(1);

    $group1 = Group::factory()->create(['name' => 'Group 1']);

    // Create two students with Student A having significantly more XP
    $studentA = Student::factory()->create([
        'name' => 'Student A',
        'group' => 'Group 1',
        'coins' => 200,
        'xp' => 200,
        'idle' => false,
    ]);

    $studentB = Student::factory()->create([
        'name' => 'Student B',
        'group' => 'Group 1',
        'coins' => 80,
        'xp' => 80,
        'idle' => false,
    ]);

    // Create teacher with group access for authorization
    $teacher = Student::factory()->create(['group' => 'Group 1']);
    GroupTeacherRole::create([
        'group_id' => $group1->id,
        'student_id' => $teacher->id,
        'role' => 'assistant_teacher',
    ]);

    // Create initial records using DB::table to avoid triggering rank improvements during setup
    // Use 'quran' category with xp_points so recalculateXp() produces the correct XP values
    DB::table('records')->insert([
        [
            'student_id' => $studentA->id,
            'points' => 200,
            'xp_points' => 200,
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'student_id' => $studentB->id,
            'points' => 80,
            'xp_points' => 80,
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

    // Act as teacher and create a small repeat record for Student B
    $this->actingAs($teacher, 'student');

    // Create a repeat record with 5 repeats (5 * 10 pages * 1 point = 50 points)
    // This won't surpass Student A (80 + 50 = 130 < 200)
    $response = $this->post(route('repeat-record.store', ['student' => $studentB]), [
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

    $studentB->refresh();

    // Student B should now have 80 + 50 = 130 xp (still rank 2, no rank improvement)
    expect($studentB->xp)->toEqual(130);
    expect($studentB->system_wide_rank)->toBe(2);

    // Get the created repeat record
    $repeatRecord = RepeatRecord::where('student_id', $studentB->id)->first();
    expect($repeatRecord)->not->toBeNull();

    // Now update the repeat record to increase repeats significantly
    // Update from 5 to 25 repeats (adds 20 * 10 pages * 1 point = 200 more points)
    // This WILL surpass Student A (130 + 200 = 330 > 200)
    $response = $this->putJson("/api/repeat-records/{$repeatRecord->id}", [
        'repeat_id' => $repeatRecord->repeat_id,
        'name' => $surah->name,
        'repeats' => 25,
        'date' => now()->format('Y-m-d'),
        'mark' => 10,
        'notes' => null,
        'method' => 'l',
        'status' => 'accepted',
    ]);

    $response->assertSuccessful();

    // Refresh students
    $studentA->refresh();
    $studentB->refresh();

    // Student B should now have 130 + 200 = 330 xp
    // Rank improvement reward (+10) only affects coins, not XP
    expect($studentB->xp)->toEqual(330);

    // Student B should now have 130 + 200 + 10 = 340 coins
    expect($studentB->coins)->toBe(340);

    // Student B should now be rank 1 (surpassing Student A who has 200)
    expect($studentB->system_wide_rank)->toBe(1);
    expect($studentA->system_wide_rank)->toBe(2);

    // Verify rank improvement record was created during the update
    $rankImprovementRecord = Record::where('student_id', $studentB->id)
        ->where('category', 'rank_improvement')
        ->first();

    expect($rankImprovementRecord)->not->toBeNull();
    expect($rankImprovementRecord->points)->toBe(10); // 1 rank * 10 points
});
