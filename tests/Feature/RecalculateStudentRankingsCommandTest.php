<?php

use App\Models\Student;

it('recalculates all student rankings via command', function () {
    // Create students with different xp
    $student1 = Student::factory()->create([
        'name' => 'Student 1',
        'group' => 'Group A',
        'coins' => 100,
        'xp' => 100,
        'idle' => false,
        'system_wide_rank' => null,
        'group_rank' => null,
    ]);

    $student2 = Student::factory()->create([
        'name' => 'Student 2',
        'group' => 'Group A',
        'coins' => 150,
        'xp' => 150,
        'idle' => false,
        'system_wide_rank' => null,
        'group_rank' => null,
    ]);

    $student3 = Student::factory()->create([
        'name' => 'Student 3',
        'group' => 'Group B',
        'coins' => 80,
        'xp' => 80,
        'idle' => false,
        'system_wide_rank' => null,
        'group_rank' => null,
    ]);

    // Run the command
    $this->artisan('rankings:recalculate')
        ->expectsOutput('Starting ranking recalculation...')
        ->expectsOutput('Ranking recalculation completed successfully!')
        ->assertExitCode(0);

    // Refresh students from database
    $student1->refresh();
    $student2->refresh();
    $student3->refresh();

    // Verify system-wide rankings
    expect($student2->system_wide_rank)->toBe(1); // 150 coins
    expect($student1->system_wide_rank)->toBe(2); // 100 coins
    expect($student3->system_wide_rank)->toBe(3); // 80 coins

    // Verify group rankings
    expect($student2->group_rank)->toBe(1); // Group A, 150 coins
    expect($student1->group_rank)->toBe(2); // Group A, 100 coins
    expect($student3->group_rank)->toBe(1); // Group B, 80 coins (only one in group)
});

it('command handles idle students correctly', function () {
    $activeStudent = Student::factory()->create([
        'coins' => 100,
        'xp' => 100,
        'idle' => false,
    ]);

    $idleStudent = Student::factory()->create([
        'coins' => 200,
        'xp' => 200,
        'idle' => true,
    ]);

    $this->artisan('rankings:recalculate')->assertExitCode(0);

    $activeStudent->refresh();
    $idleStudent->refresh();

    // Active student should be ranked
    expect($activeStudent->system_wide_rank)->not->toBeNull();

    // Idle student should not be ranked
    expect($idleStudent->system_wide_rank)->toBeNull();
});

it('command updates existing rankings', function () {
    $student = Student::factory()->create([
        'coins' => 100,
        'xp' => 100,
        'idle' => false,
        'system_wide_rank' => 999, // Old incorrect rank
        'group_rank' => 999, // Old incorrect rank
    ]);

    $this->artisan('rankings:recalculate')->assertExitCode(0);

    $student->refresh();

    // Rankings should be updated to correct values
    expect($student->system_wide_rank)->toBe(1);
    expect($student->group_rank)->toBe(1);
});
