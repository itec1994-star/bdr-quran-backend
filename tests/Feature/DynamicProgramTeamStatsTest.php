<?php

use App\Models\DynamicProgram;
use App\Models\DynamicProgramAssignment;
use App\Models\DynamicProgramSubmission;
use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\Student;
use App\Models\Team;

beforeEach(function () {
    $this->group = Group::factory()->create(['name' => 'stats_group']);
    $this->teacher = Student::factory()->create(['name' => 'Teacher', 'group' => 'stats_group']);
    GroupTeacherRole::create([
        'group_id' => $this->group->id,
        'student_id' => $this->teacher->id,
        'role' => 'circle_teacher',
    ]);

    $this->program = DynamicProgram::create([
        'name' => 'Test Program',
        'fields' => [['name' => 'task', 'choices' => [['label' => 'done', 'gems' => 5]]]],
    ]);
    DynamicProgramAssignment::create([
        'dynamic_program_id' => $this->program->id,
        'group_id' => $this->group->id,
    ]);

    $this->teamA = Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Team A']);
    $this->teamB = Team::factory()->create(['group_id' => $this->group->id, 'name' => 'Team B']);

    $this->s1 = Student::factory()->create(['group' => 'stats_group', 'team_id' => $this->teamA->id, 'idle' => false]);
    $this->s2 = Student::factory()->create(['group' => 'stats_group', 'team_id' => $this->teamA->id, 'idle' => false]);
    $this->s3 = Student::factory()->create(['group' => 'stats_group', 'team_id' => $this->teamB->id, 'idle' => false]);
    $this->s4 = Student::factory()->create(['group' => 'stats_group', 'team_id' => null, 'idle' => false]);

    // s1: 10 gems, s2: 5 gems, s3: 8 gems, s4: 3 gems (unassigned)
    DynamicProgramSubmission::create([
        'dynamic_program_id' => $this->program->id,
        'student_id' => $this->s1->id,
        'date' => '2026-02-20',
        'selections' => [0],
        'total_gems' => 10,
    ]);
    DynamicProgramSubmission::create([
        'dynamic_program_id' => $this->program->id,
        'student_id' => $this->s2->id,
        'date' => '2026-02-20',
        'selections' => [0],
        'total_gems' => 5,
    ]);
    DynamicProgramSubmission::create([
        'dynamic_program_id' => $this->program->id,
        'student_id' => $this->s3->id,
        'date' => '2026-02-20',
        'selections' => [0],
        'total_gems' => 8,
    ]);
    DynamicProgramSubmission::create([
        'dynamic_program_id' => $this->program->id,
        'student_id' => $this->s4->id,
        'date' => '2026-02-20',
        'selections' => [0],
        'total_gems' => 3,
    ]);
});

it('returns team-level aggregated gems', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->getJson("/api/dynamic-programs/{$this->program->id}/team-stats?group=stats_group");

    $response->assertStatus(200);
    $data = $response->json();

    // Team A = 10 + 5 = 15, Team B = 8, unassigned = 3
    $teamAEntry = collect($data)->firstWhere('team_id', $this->teamA->id);
    $teamBEntry = collect($data)->firstWhere('team_id', $this->teamB->id);

    expect($teamAEntry['total_gems'])->toBe(15);
    expect($teamAEntry['members_count'])->toBe(2);
    expect($teamBEntry['total_gems'])->toBe(8);
    expect($teamBEntry['members_count'])->toBe(1);
});

it('includes unassigned students entry', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->getJson("/api/dynamic-programs/{$this->program->id}/team-stats?group=stats_group");

    $data = $response->json();
    $unassigned = collect($data)->firstWhere('team_id', null);

    expect($unassigned)->not->toBeNull();
    expect($unassigned['total_gems'])->toBe(3);
    // members_count is 2 because the teacher (no team, same group) is also unassigned
    expect($unassigned['members_count'])->toBe(2);
});

it('sorts by total_gems desc', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->getJson("/api/dynamic-programs/{$this->program->id}/team-stats?group=stats_group");

    $data = $response->json();
    $gems = array_column($data, 'total_gems');

    expect($gems)->toBe(collect($gems)->sortDesc()->values()->all());
});

it('filters by group param', function () {
    $otherGroup = Group::factory()->create(['name' => 'other_stats_group']);
    $otherStudent = Student::factory()->create(['group' => 'other_stats_group', 'team_id' => null, 'idle' => false]);
    DynamicProgramSubmission::create([
        'dynamic_program_id' => $this->program->id,
        'student_id' => $otherStudent->id,
        'date' => '2026-02-20',
        'selections' => [0],
        'total_gems' => 100,
    ]);

    $this->actingAs($this->teacher, 'student');

    $response = $this->getJson("/api/dynamic-programs/{$this->program->id}/team-stats?group=stats_group");

    $data = $response->json();
    $allGems = collect($data)->sum('total_gems');

    // Should only include stats_group students: 15 + 8 + 3 = 26
    expect($allGems)->toBe(26);
});

it('includes members sorted by total_gems desc', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->getJson("/api/dynamic-programs/{$this->program->id}/team-stats?group=stats_group");

    $data = $response->json();
    $teamA = collect($data)->firstWhere('team_id', $this->teamA->id);

    expect($teamA)->toHaveKey('members');
    expect($teamA['members'])->toHaveCount(2);
    // s1 has 10 gems, s2 has 5 gems — s1 should come first
    expect($teamA['members'][0]['id'])->toBe($this->s1->id);
    expect($teamA['members'][0]['total_gems'])->toBe(10);
    expect($teamA['members'][1]['id'])->toBe($this->s2->id);
    expect($teamA['members'][1]['total_gems'])->toBe(5);
});

it('students endpoint includes team_id and team_name', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->getJson("/api/dynamic-programs/{$this->program->id}/students?group=stats_group");

    $response->assertStatus(200);
    $data = $response->json();

    $s1Entry = collect($data)->firstWhere('id', $this->s1->id);
    expect($s1Entry)->toHaveKey('team_id');
    expect($s1Entry)->toHaveKey('team_name');
    expect($s1Entry['team_id'])->toBe($this->teamA->id);
    expect($s1Entry['team_name'])->toBe('Team A');

    $s4Entry = collect($data)->firstWhere('id', $this->s4->id);
    expect($s4Entry['team_id'])->toBeNull();
    expect($s4Entry['team_name'])->toBeNull();
});
