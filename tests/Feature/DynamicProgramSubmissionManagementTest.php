<?php

use App\Models\DynamicProgram;
use App\Models\DynamicProgramAssignment;
use App\Models\DynamicProgramSubmission;
use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\Student;

beforeEach(function () {
    $this->group = Group::factory()->create(['name' => 'sub_mgmt_group']);
    $this->teacher = Student::factory()->create(['name' => 'Teacher', 'group' => 'sub_mgmt_group']);
    GroupTeacherRole::create([
        'group_id' => $this->group->id,
        'student_id' => $this->teacher->id,
        'role' => 'circle_teacher',
    ]);

    $this->program = DynamicProgram::create([
        'name' => 'Test Program',
        'fields' => [
            ['name' => 'task', 'type' => 'single', 'choices' => [
                ['label' => 'none', 'gems' => 0],
                ['label' => 'half', 'gems' => 5],
                ['label' => 'full', 'gems' => 10],
            ]],
        ],
    ]);
    DynamicProgramAssignment::create([
        'dynamic_program_id' => $this->program->id,
        'group_id' => $this->group->id,
    ]);

    $this->student = Student::factory()->create(['group' => 'sub_mgmt_group', 'idle' => false]);
});

// ─── Student same-day update ───────────────────────────────────────

it('allows student to update today\'s submission', function () {
    $this->actingAs($this->teacher, 'student');
    $today = now('Asia/Damascus')->format('Y-m-d');

    // First submission: choice 1 = 5 gems
    $this->postJson("/api/students/{$this->student->id}/dynamic-programs/{$this->program->id}/submit", [
        'date' => $today,
        'selections' => [1],
    ])->assertStatus(200)->assertJson(['total_gems' => 5, 'updated' => false]);

    // Re-submit same day: choice 2 = 10 gems — should update
    $response = $this->postJson("/api/students/{$this->student->id}/dynamic-programs/{$this->program->id}/submit", [
        'date' => $today,
        'selections' => [2],
    ]);

    $response->assertStatus(200);
    $response->assertJson(['total_gems' => 10, 'updated' => true]);

    // Only one record should exist for today
    expect(DynamicProgramSubmission::where('dynamic_program_id', $this->program->id)
        ->where('student_id', $this->student->id)
        ->where('date', $today)
        ->count())->toBe(1);

    // Gems should reflect the updated value
    $sub = DynamicProgramSubmission::where('dynamic_program_id', $this->program->id)
        ->where('student_id', $this->student->id)
        ->where('date', $today)
        ->first();
    expect($sub->total_gems)->toBe(10);
});

it('rejects student update for past submission', function () {
    $this->actingAs($this->teacher, 'student');
    $today = now('Asia/Damascus')->format('Y-m-d');

    // Submit for today
    $this->postJson("/api/students/{$this->student->id}/dynamic-programs/{$this->program->id}/submit", [
        'date' => $today,
        'selections' => [1],
    ])->assertStatus(200);

    // Travel to next day so the original "today" is now in the past
    $this->travel(1)->days();

    // The original $today is now yesterday — try to re-submit for it
    $newYesterday = now('Asia/Damascus')->subDay()->format('Y-m-d');
    expect($newYesterday)->toBe($today);

    $response = $this->postJson("/api/students/{$this->student->id}/dynamic-programs/{$this->program->id}/submit", [
        'date' => $newYesterday,
        'selections' => [2],
    ]);

    $response->assertStatus(409);

    // Original record should be unchanged
    $sub = DynamicProgramSubmission::where('dynamic_program_id', $this->program->id)
        ->where('student_id', $this->student->id)
        ->where('date', $today)
        ->first();
    expect($sub->total_gems)->toBe(5);
});

it('still allows first submission for yesterday when no record exists', function () {
    $this->actingAs($this->teacher, 'student');
    $yesterday = now('Asia/Damascus')->subDay()->format('Y-m-d');

    $response = $this->postJson("/api/students/{$this->student->id}/dynamic-programs/{$this->program->id}/submit", [
        'date' => $yesterday,
        'selections' => [1],
    ]);

    $response->assertStatus(200);
    $response->assertJson(['total_gems' => 5, 'updated' => false]);
});

it('allows multiple updates to today\'s submission preserving correct gems', function () {
    $this->actingAs($this->teacher, 'student');
    $today = now('Asia/Damascus')->format('Y-m-d');

    // First: 0 gems
    $this->postJson("/api/students/{$this->student->id}/dynamic-programs/{$this->program->id}/submit", [
        'date' => $today,
        'selections' => [0],
    ])->assertJson(['total_gems' => 0]);

    // Second: 5 gems
    $this->postJson("/api/students/{$this->student->id}/dynamic-programs/{$this->program->id}/submit", [
        'date' => $today,
        'selections' => [1],
    ])->assertJson(['total_gems' => 5]);

    // Third: 10 gems
    $this->postJson("/api/students/{$this->student->id}/dynamic-programs/{$this->program->id}/submit", [
        'date' => $today,
        'selections' => [2],
    ])->assertJson(['total_gems' => 10]);

    // Still only one record
    expect(DynamicProgramSubmission::where('dynamic_program_id', $this->program->id)
        ->where('student_id', $this->student->id)
        ->where('date', $today)
        ->count())->toBe(1);
});

// ─── Today submission endpoint ─────────────────────────────────────

it('returns today\'s submission when it exists', function () {
    $this->actingAs($this->teacher, 'student');
    $today = now('Asia/Damascus')->format('Y-m-d');

    $this->postJson("/api/students/{$this->student->id}/dynamic-programs/{$this->program->id}/submit", [
        'date' => $today,
        'selections' => [2],
    ]);

    $response = $this->getJson("/api/students/{$this->student->id}/dynamic-programs/{$this->program->id}/today");

    $response->assertStatus(200);
    $data = $response->json();
    expect($data)->not->toBeNull();
    expect($data['date'])->toBe($today);
    expect($data['total_gems'])->toBe(10);
    expect($data['selections'])->toBe([2]);
});

it('returns null when no submission exists for today', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->getJson("/api/students/{$this->student->id}/dynamic-programs/{$this->program->id}/today");

    $response->assertStatus(200);
    $response->assertJsonMissing(['id']);
});

it('does not return yesterday\'s submission from today endpoint', function () {
    $this->actingAs($this->teacher, 'student');
    $yesterday = now('Asia/Damascus')->subDay()->format('Y-m-d');

    // Submit for yesterday
    $this->postJson("/api/students/{$this->student->id}/dynamic-programs/{$this->program->id}/submit", [
        'date' => $yesterday,
        'selections' => [2],
    ]);

    $response = $this->getJson("/api/students/{$this->student->id}/dynamic-programs/{$this->program->id}/today");

    $response->assertStatus(200);
    $response->assertJsonMissing(['id']);
});

// ─── Admin update submission ───────────────────────────────────────

it('admin can update any submission with recalculated gems', function () {
    $this->actingAs($this->teacher, 'student');

    $submission = DynamicProgramSubmission::create([
        'dynamic_program_id' => $this->program->id,
        'student_id' => $this->student->id,
        'date' => '2026-01-15',
        'selections' => [0],
        'total_gems' => 0,
    ]);

    $response = $this->patchJson("/api/dynamic-program-submissions/{$submission->id}", [
        'selections' => [2],
    ]);

    $response->assertStatus(200);
    $response->assertJson(['total_gems' => 10]);

    $submission->refresh();
    expect($submission->total_gems)->toBe(10);
    expect($submission->selections)->toBe([2]);
});

it('admin can update submission date', function () {
    $this->actingAs($this->teacher, 'student');

    $submission = DynamicProgramSubmission::create([
        'dynamic_program_id' => $this->program->id,
        'student_id' => $this->student->id,
        'date' => '2026-01-15',
        'selections' => [1],
        'total_gems' => 5,
    ]);

    $response = $this->patchJson("/api/dynamic-program-submissions/{$submission->id}", [
        'selections' => [1],
        'date' => '2026-01-20',
    ]);

    $response->assertStatus(200);
    $submission->refresh();
    expect($submission->date->format('Y-m-d'))->toBe('2026-01-20');
});

it('admin update requires selections field', function () {
    $this->actingAs($this->teacher, 'student');

    $submission = DynamicProgramSubmission::create([
        'dynamic_program_id' => $this->program->id,
        'student_id' => $this->student->id,
        'date' => '2026-01-15',
        'selections' => [1],
        'total_gems' => 5,
    ]);

    $response = $this->patchJson("/api/dynamic-program-submissions/{$submission->id}", []);

    $response->assertStatus(422);
});

it('admin update recalculates gems for multi-choice program', function () {
    $multiProgram = DynamicProgram::create([
        'name' => 'Multi Program',
        'fields' => [
            ['name' => 'tasks', 'type' => 'multi', 'choices' => [
                ['label' => 'A', 'gems' => 3],
                ['label' => 'B', 'gems' => 5],
                ['label' => 'C', 'gems' => 7],
            ]],
        ],
    ]);

    $submission = DynamicProgramSubmission::create([
        'dynamic_program_id' => $multiProgram->id,
        'student_id' => $this->student->id,
        'date' => '2026-01-15',
        'selections' => [[0]],
        'total_gems' => 3,
    ]);

    $this->actingAs($this->teacher, 'student');

    // Update to select A + C = 3 + 7 = 10
    $response = $this->patchJson("/api/dynamic-program-submissions/{$submission->id}", [
        'selections' => [[0, 2]],
    ]);

    $response->assertStatus(200);
    $response->assertJson(['total_gems' => 10]);
});

// ─── Admin delete submission ───────────────────────────────────────

it('admin can delete a submission', function () {
    $this->actingAs($this->teacher, 'student');

    $submission = DynamicProgramSubmission::create([
        'dynamic_program_id' => $this->program->id,
        'student_id' => $this->student->id,
        'date' => '2026-01-15',
        'selections' => [1],
        'total_gems' => 5,
    ]);

    $response = $this->deleteJson("/api/dynamic-program-submissions/{$submission->id}");

    $response->assertStatus(200);
    $response->assertJson(['status' => 'ok']);

    expect(DynamicProgramSubmission::find($submission->id))->toBeNull();
});

it('admin delete returns 404 for non-existent submission', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->deleteJson('/api/dynamic-program-submissions/999999');

    $response->assertStatus(404);
});
