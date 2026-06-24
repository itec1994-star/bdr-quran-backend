<?php

use App\Models\Group;
use App\Models\Permission;
use App\Models\Student;
use App\Services\StudentRankingService;

beforeEach(function () {
    // Create permission for teachers
    $this->teacherPermission = Permission::factory()->create([
        'name' => 'can_add_records',
        'slug' => 'Can Add Records',
    ]);

    // Create groups with different levels
    $this->group1 = Group::factory()->create([
        'name' => 'Group_Level_1',
        'slug' => 'Group Level 1',
        'level' => 1,
    ]);

    $this->group2 = Group::factory()->create([
        'name' => 'Group_Level_2',
        'slug' => 'Group Level 2',
        'level' => 2,
    ]);

    $this->group3 = Group::factory()->create([
        'name' => 'Group_Level_3',
        'slug' => 'Group Level 3',
        'level' => 3,
    ]);

    // Create students in Group Level 1
    $this->level1Student1 = Student::factory()->create([
        'name' => 'Level 1 Student 1',
        'group' => $this->group1->name,
        'coins' => 1000,
        'xp' => 1000,
        'idle' => false,
    ]);

    $this->level1Teacher = Student::factory()->create([
        'name' => 'Level 1 Teacher',
        'group' => $this->group1->name,
        'coins' => 900,
        'xp' => 900,
        'idle' => false,
    ]);
    $this->level1Teacher->permissions()->attach($this->teacherPermission->id);

    $this->level1Student2 = Student::factory()->create([
        'name' => 'Level 1 Student 2',
        'group' => $this->group1->name,
        'coins' => 800,
        'xp' => 800,
        'idle' => false,
    ]);

    // Create students in Group Level 2
    $this->level2Student1 = Student::factory()->create([
        'name' => 'Level 2 Student 1',
        'group' => $this->group2->name,
        'coins' => 700,
        'xp' => 700,
        'idle' => false,
    ]);

    $this->level2Teacher = Student::factory()->create([
        'name' => 'Level 2 Teacher',
        'group' => $this->group2->name,
        'coins' => 600,
        'xp' => 600,
        'idle' => false,
    ]);
    $this->level2Teacher->permissions()->attach($this->teacherPermission->id);

    $this->level2Student2 = Student::factory()->create([
        'name' => 'Level 2 Student 2',
        'group' => $this->group2->name,
        'coins' => 500,
        'xp' => 500,
        'idle' => false,
    ]);

    // Create students in Group Level 3
    $this->level3Student1 = Student::factory()->create([
        'name' => 'Level 3 Student 1',
        'group' => $this->group3->name,
        'coins' => 400,
        'xp' => 400,
        'idle' => false,
    ]);

    $this->level3Teacher = Student::factory()->create([
        'name' => 'Level 3 Teacher',
        'group' => $this->group3->name,
        'coins' => 300,
        'xp' => 300,
        'idle' => false,
    ]);
    $this->level3Teacher->permissions()->attach($this->teacherPermission->id);

    $this->level3Student2 = Student::factory()->create([
        'name' => 'Level 3 Student 2',
        'group' => $this->group3->name,
        'coins' => 200,
        'xp' => 200,
        'idle' => false,
    ]);

    // Calculate rankings
    $rankingService = app(StudentRankingService::class);
    $rankingService->recalculateAll();

    // Refresh all students to get their ranks
    $this->level1Student1->refresh();
    $this->level1Teacher->refresh();
    $this->level1Student2->refresh();
    $this->level2Student1->refresh();
    $this->level2Teacher->refresh();
    $this->level2Student2->refresh();
    $this->level3Student1->refresh();
    $this->level3Teacher->refresh();
    $this->level3Student2->refresh();
});

it('level 1 students can see neighbors from all levels in system-wide ranking', function () {
    $previousStudent = $this->level1Student2->getPreviousSystemWideRankedStudent();
    expect($previousStudent)->not->toBeNull();
    expect($previousStudent['student']->id)->toBe($this->level1Teacher->id);

    $nextStudent = $this->level1Student2->getNextSystemWideRankedStudent();
    expect($nextStudent)->not->toBeNull();
    expect($nextStudent['student']->id)->toBe($this->level2Student1->id);
});

it('level 2 students can only see levels 2 and 3 in system-wide ranking', function () {
    $nextStudent = $this->level2Student1->getNextSystemWideRankedStudent();
    expect($nextStudent)->not->toBeNull();
    expect($nextStudent['student']->id)->toBe($this->level2Teacher->id);

    // Cannot see level 1 students
    $previousStudent = $this->level2Student1->getPreviousSystemWideRankedStudent();
    expect($previousStudent)->toBeNull();
});

it('level 3 students can only see level 3 in system-wide ranking', function () {
    $nextStudent = $this->level3Student1->getNextSystemWideRankedStudent();
    expect($nextStudent)->not->toBeNull();
    expect($nextStudent['student']->id)->toBe($this->level3Teacher->id);
});

it('group ranking ignores level filtering', function () {
    $previousStudent = $this->level1Student2->getPreviousGroupRankedStudent();
    expect($previousStudent)->not->toBeNull();
    expect($previousStudent['student']->id)->toBe($this->level1Teacher->id);
});

it('returns null when no eligible neighbors exist', function () {
    $topLevel3Student = Student::factory()->create([
        'name' => 'Top Level 3 Student',
        'group' => $this->group3->name,
        'coins' => 10000,
        'xp' => 10000,
        'idle' => false,
    ]);

    app(StudentRankingService::class)->recalculateAll();
    $topLevel3Student->refresh();

    // Level 3 student at rank 1 cannot see any level 1 or 2 students above them
    $previousStudent = $topLevel3Student->getPreviousSystemWideRankedStudent();
    expect($previousStudent)->toBeNull();
});
