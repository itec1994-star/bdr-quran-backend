<?php

use App\Models\Record;
use App\Models\Student;

it('returns basic student info', function () {
    $student = Student::factory()->create();

    $this->actingAs($student, 'student');

    $response = $this->get(route('student.profile', ['student' => $student->id]));

    $response->assertStatus(200);

    $response->assertJson([
        'name' => $student->name,
        'group' => $student->group,
    ]);
});

it('returns the group ranking', function () {
    $student = Student::factory()->create([
        'group' => 'Test Group',
        'coins' => 0,
        'xp' => 0,
        'idle' => false,
    ]);

    // Create another student in the same group with fewer coins
    $student2 = Student::factory()->create([
        'group' => 'Test Group',
        'coins' => 0,
        'xp' => 0,
        'idle' => false,
    ]);

    // Create records to give students coins
    Record::create([
        'student_id' => $student->id,
        'points' => 100,
        'category' => 'bonus',
        'date' => now(),
    ]);

    Record::create([
        'student_id' => $student2->id,
        'points' => 50,
        'category' => 'bonus',
        'date' => now(),
    ]);

    $student->refresh();
    $student2->refresh();

    // Recalculate rankings
    app(\App\Services\StudentRankingService::class)->recalculateAll();

    $this->actingAs($student, 'student');

    $response = $this->get(route('student.profile', ['student' => $student->id]));

    $response->assertStatus(200);
    $response->assertJson([
        'group_rank' => 1,
    ]);
});

it('returns the system ranking', function () {
    $student = Student::factory()->create([
        'coins' => 0,
        'xp' => 0,
        'idle' => false,
    ]);

    // Create other students with different coins
    $student2 = Student::factory()->create([
        'coins' => 0,
        'xp' => 0,
        'idle' => false,
    ]);

    $student3 = Student::factory()->create([
        'coins' => 0,
        'xp' => 0,
        'idle' => false,
    ]);

    // Create records to give students coins and xp
    Record::create([
        'student_id' => $student->id,
        'points' => 100,
        'category' => 'quran',
        'date' => now(),
    ]);

    Record::create([
        'student_id' => $student2->id,
        'points' => 150,
        'category' => 'quran',
        'date' => now(),
    ]);

    Record::create([
        'student_id' => $student3->id,
        'points' => 50,
        'category' => 'quran',
        'date' => now(),
    ]);

    $student->refresh();
    $student2->refresh();
    $student3->refresh();

    // Verify the students have the correct xp
    expect($student->xp)->toEqual(100);
    expect($student2->xp)->toEqual(150);
    expect($student3->xp)->toEqual(50);

    // Recalculate rankings
    app(\App\Services\StudentRankingService::class)->recalculateAll();

    $student->refresh();
    $student2->refresh();
    $student3->refresh();

    // Verify rankings are correct
    expect($student2->system_wide_rank)->toBe(1); // 150 coins - rank 1
    expect($student->system_wide_rank)->toBe(2);  // 100 coins - rank 2
    expect($student3->system_wide_rank)->toBe(3); // 50 coins - rank 3

    $this->actingAs($student, 'student');

    $response = $this->get(route('student.profile', ['student' => $student->id]));

    $response->assertStatus(200);
    $response->assertJson([
        'system_wide_rank' => 2,
    ]);
});
