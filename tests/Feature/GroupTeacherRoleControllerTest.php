<?php

use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\Permission;
use App\Models\Student;

beforeEach(function () {
    $this->group = Group::factory()->create(['name' => 'test_group']);
    $this->admin = Student::factory()->create([
        'name' => 'Admin',
        'group' => 'test_group',
    ]);

    // Create access permission so the store endpoint can attach it
    Permission::factory()->create(['name' => 'access_test_group']);
});

// ==================== NORMAL FLOW ====================

it('successfully assigns a teacher role to a student', function () {
    $this->actingAs($this->admin, 'student');

    $student = Student::factory()->create(['group' => 'test_group']);

    $response = $this->postJson("/api/groups/{$this->group->id}/teachers", [
        'student_id' => $student->id,
        'role' => 'assistant_teacher',
    ]);

    $response->assertStatus(201);
    $this->assertDatabaseHas('group_teacher_roles', [
        'group_id' => $this->group->id,
        'student_id' => $student->id,
        'role' => 'assistant_teacher',
    ]);
});

it('defaults role to assistant_teacher when not provided', function () {
    $this->actingAs($this->admin, 'student');

    $student = Student::factory()->create(['group' => 'test_group']);

    $response = $this->postJson("/api/groups/{$this->group->id}/teachers", [
        'student_id' => $student->id,
    ]);

    $response->assertStatus(201);
    $this->assertDatabaseHas('group_teacher_roles', [
        'group_id' => $this->group->id,
        'student_id' => $student->id,
        'role' => 'assistant_teacher',
    ]);
});

it('attaches access permission to the student (can_add_records is group-scoped via GroupTeacherRole)', function () {
    $this->actingAs($this->admin, 'student');

    $student = Student::factory()->create(['group' => 'test_group']);

    $response = $this->postJson("/api/groups/{$this->group->id}/teachers", [
        'student_id' => $student->id,
        'role' => 'assistant_teacher',
    ]);

    $response->assertStatus(201);

    $permissionNames = $student->permissions()->pluck('name')->toArray();
    expect($permissionNames)->toContain('access_test_group');
    // can_add_records is no longer attached as a global permission;
    // it is now derived from GroupTeacherRole records via scopedPermissions()
    expect($permissionNames)->not->toContain('can_add_records');
});

// ==================== IDEMPOTENCY CHECK ====================

it('returns 409 when assigning a duplicate teacher role', function () {
    $this->actingAs($this->admin, 'student');

    $student = Student::factory()->create(['group' => 'test_group']);

    // Create the assignment first
    GroupTeacherRole::create([
        'group_id' => $this->group->id,
        'student_id' => $student->id,
        'role' => 'assistant_teacher',
    ]);

    // Try to create the same assignment again
    $response = $this->postJson("/api/groups/{$this->group->id}/teachers", [
        'student_id' => $student->id,
        'role' => 'assistant_teacher',
    ]);

    $response->assertStatus(409);
    $response->assertJson([
        'message' => 'This student is already assigned as a teacher with this role in this group.',
    ]);

    // Should still only have one assignment
    $count = GroupTeacherRole::where('group_id', $this->group->id)
        ->where('student_id', $student->id)
        ->where('role', 'assistant_teacher')
        ->count();
    expect($count)->toBe(1);
});

it('allows same student with a different role in the same group', function () {
    $this->actingAs($this->admin, 'student');

    $student = Student::factory()->create(['group' => 'test_group']);

    // Create the first assignment
    GroupTeacherRole::create([
        'group_id' => $this->group->id,
        'student_id' => $student->id,
        'role' => 'assistant_teacher',
    ]);

    // Assign a different role — should succeed
    $response = $this->postJson("/api/groups/{$this->group->id}/teachers", [
        'student_id' => $student->id,
        'role' => 'main_teacher',
    ]);

    $response->assertStatus(201);
});

// ==================== RATE-LIMITING GUARD ====================

it('allows up to 5 teacher assignments within a minute', function () {
    $this->actingAs($this->admin, 'student');

    // Create 5 students and assign them all
    for ($i = 1; $i <= 5; $i++) {
        $student = Student::factory()->create(['group' => 'test_group']);
        $response = $this->postJson("/api/groups/{$this->group->id}/teachers", [
            'student_id' => $student->id,
            'role' => 'assistant_teacher',
        ]);
        $response->assertStatus(201);
    }

    expect(GroupTeacherRole::where('group_id', $this->group->id)->count())->toBe(5);
});

it('rejects the 6th teacher assignment within a minute with 429', function () {
    $this->actingAs($this->admin, 'student');

    // Create 5 assignments directly in the DB (all within the last minute)
    for ($i = 1; $i <= 5; $i++) {
        $student = Student::factory()->create(['group' => 'test_group']);
        GroupTeacherRole::create([
            'group_id' => $this->group->id,
            'student_id' => $student->id,
            'role' => 'assistant_teacher',
        ]);
    }

    // The 6th assignment should be rejected
    $sixthStudent = Student::factory()->create(['group' => 'test_group']);
    $response = $this->postJson("/api/groups/{$this->group->id}/teachers", [
        'student_id' => $sixthStudent->id,
        'role' => 'assistant_teacher',
    ]);

    $response->assertStatus(429);
    $response->assertJson([
        'message' => 'Too many teacher assignments at once — please confirm this is intentional.',
    ]);

    // The 6th student should NOT have been assigned
    $this->assertDatabaseMissing('group_teacher_roles', [
        'group_id' => $this->group->id,
        'student_id' => $sixthStudent->id,
    ]);
});

it('allows assignments after the rate-limit window expires', function () {
    $this->actingAs($this->admin, 'student');

    // Create 5 assignments with timestamps older than 1 minute
    for ($i = 1; $i <= 5; $i++) {
        $student = Student::factory()->create(['group' => 'test_group']);
        GroupTeacherRole::create([
            'group_id' => $this->group->id,
            'student_id' => $student->id,
            'role' => 'assistant_teacher',
            'created_at' => now()->subMinutes(2),
            'updated_at' => now()->subMinutes(2),
        ]);
    }

    // A new assignment should succeed since the old ones are outside the 1-minute window
    $newStudent = Student::factory()->create(['group' => 'test_group']);
    $response = $this->postJson("/api/groups/{$this->group->id}/teachers", [
        'student_id' => $newStudent->id,
        'role' => 'assistant_teacher',
    ]);

    $response->assertStatus(201);
});

it('rate-limits per group — assignments in another group do not count', function () {
    $this->actingAs($this->admin, 'student');

    $otherGroup = Group::factory()->create(['name' => 'other_group']);

    // Create 5 assignments in the OTHER group
    for ($i = 1; $i <= 5; $i++) {
        $student = Student::factory()->create(['group' => 'other_group']);
        GroupTeacherRole::create([
            'group_id' => $otherGroup->id,
            'student_id' => $student->id,
            'role' => 'assistant_teacher',
        ]);
    }

    // Assignment in the original group should still succeed
    $newStudent = Student::factory()->create(['group' => 'test_group']);
    $response = $this->postJson("/api/groups/{$this->group->id}/teachers", [
        'student_id' => $newStudent->id,
        'role' => 'assistant_teacher',
    ]);

    $response->assertStatus(201);
});
