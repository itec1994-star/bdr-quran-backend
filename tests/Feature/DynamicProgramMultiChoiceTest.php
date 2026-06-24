<?php

use App\Models\DynamicProgram;
use App\Models\DynamicProgramAssignment;
use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\Student;

beforeEach(function () {
    $this->group = Group::factory()->create(['name' => 'multi_group']);
    $this->teacher = Student::factory()->create(['name' => 'Teacher', 'group' => 'multi_group']);
    GroupTeacherRole::create([
        'group_id' => $this->group->id,
        'student_id' => $this->teacher->id,
        'role' => 'assistant_teacher',
    ]);
    DynamicProgramAssignment::create([
        'dynamic_program_id' => ($this->singleProgram = DynamicProgram::create([
            'name' => 'Single Choice Program',
            'fields' => [
                ['name' => 'task', 'type' => 'single', 'choices' => [
                    ['label' => 'none', 'gems' => 0],
                    ['label' => 'half', 'gems' => 5],
                    ['label' => 'full', 'gems' => 10],
                ]],
            ],
        ]))->id,
        'group_id' => $this->group->id,
    ]);

    $this->student = Student::factory()->create(['group' => 'multi_group', 'idle' => false]);
});

it('submits single-choice field with backward compatible integer selection', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/dynamic-programs/{$this->singleProgram->id}/submit", [
        'date' => now('Asia/Damascus')->format('Y-m-d'),
        'selections' => [2], // choice index 2 = 'full' = 10 gems
    ]);

    $response->assertStatus(200);
    $response->assertJson(['total_gems' => 10]);

    $this->assertDatabaseHas('dynamic_program_submissions', [
        'student_id' => $this->student->id,
        'dynamic_program_id' => $this->singleProgram->id,
        'total_gems' => 10,
    ]);
});

it('submits multi-choice field with multiple selections', function () {
    $program = DynamicProgram::create([
        'name' => 'Multi Choice Program',
        'fields' => [
            ['name' => 'activities', 'type' => 'multi', 'choices' => [
                ['label' => 'reading', 'gems' => 3],
                ['label' => 'review', 'gems' => 5],
                ['label' => 'memorize', 'gems' => 8],
                ['label' => 'listen', 'gems' => 2],
            ]],
        ],
    ]);
    DynamicProgramAssignment::create([
        'dynamic_program_id' => $program->id,
        'group_id' => $this->group->id,
    ]);

    $this->actingAs($this->teacher, 'student');

    // Select choices 0, 2, 3 => 3 + 8 + 2 = 13 gems
    $response = $this->postJson("/api/students/{$this->student->id}/dynamic-programs/{$program->id}/submit", [
        'date' => now('Asia/Damascus')->format('Y-m-d'),
        'selections' => [[0, 2, 3]],
    ]);

    $response->assertStatus(200);
    $response->assertJson(['total_gems' => 13]);
});

it('submits mixed program with single and multi fields', function () {
    $program = DynamicProgram::create([
        'name' => 'Mixed Program',
        'fields' => [
            ['name' => 'level', 'type' => 'single', 'choices' => [
                ['label' => 'easy', 'gems' => 2],
                ['label' => 'hard', 'gems' => 5],
            ]],
            ['name' => 'tasks', 'type' => 'multi', 'choices' => [
                ['label' => 'task A', 'gems' => 3],
                ['label' => 'task B', 'gems' => 4],
                ['label' => 'task C', 'gems' => 6],
            ]],
        ],
    ]);
    DynamicProgramAssignment::create([
        'dynamic_program_id' => $program->id,
        'group_id' => $this->group->id,
    ]);

    $this->actingAs($this->teacher, 'student');

    // Single field: choice 1 (hard = 5), Multi field: choices 0,2 (task A + C = 3+6 = 9)
    // Total = 5 + 9 = 14
    $response = $this->postJson("/api/students/{$this->student->id}/dynamic-programs/{$program->id}/submit", [
        'date' => now('Asia/Damascus')->format('Y-m-d'),
        'selections' => [1, [0, 2]],
    ]);

    $response->assertStatus(200);
    $response->assertJson(['total_gems' => 14]);
});

it('submits multi-choice field with empty array for zero gems', function () {
    $program = DynamicProgram::create([
        'name' => 'Multi Empty Program',
        'fields' => [
            ['name' => 'activities', 'type' => 'multi', 'choices' => [
                ['label' => 'reading', 'gems' => 3],
                ['label' => 'review', 'gems' => 5],
            ]],
        ],
    ]);
    DynamicProgramAssignment::create([
        'dynamic_program_id' => $program->id,
        'group_id' => $this->group->id,
    ]);

    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/dynamic-programs/{$program->id}/submit", [
        'date' => now('Asia/Damascus')->format('Y-m-d'),
        'selections' => [[]],
    ]);

    $response->assertStatus(200);
    $response->assertJson(['total_gems' => 0]);
});

it('submits multi-choice field with single selection in array', function () {
    $program = DynamicProgram::create([
        'name' => 'Multi Single Selection',
        'fields' => [
            ['name' => 'activities', 'type' => 'multi', 'choices' => [
                ['label' => 'reading', 'gems' => 3],
                ['label' => 'review', 'gems' => 5],
                ['label' => 'memorize', 'gems' => 8],
            ]],
        ],
    ]);
    DynamicProgramAssignment::create([
        'dynamic_program_id' => $program->id,
        'group_id' => $this->group->id,
    ]);

    $this->actingAs($this->teacher, 'student');

    // Only select choice 2 = 8 gems
    $response = $this->postJson("/api/students/{$this->student->id}/dynamic-programs/{$program->id}/submit", [
        'date' => now('Asia/Damascus')->format('Y-m-d'),
        'selections' => [[2]],
    ]);

    $response->assertStatus(200);
    $response->assertJson(['total_gems' => 8]);
});
