<?php

use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\Record;
use App\Models\Student;

beforeEach(function () {
    $this->group1 = Group::factory()->create(['name' => 'group1']);
    $this->group2 = Group::factory()->create(['name' => 'group2']);

    // Create teacher assigned to group1 (can_add_records is now group-scoped via GroupTeacherRole)
    $this->teacher = Student::factory()->create([
        'name' => 'Teacher',
        'group' => 'group1',
        'coins' => 0,
    ]);

    GroupTeacherRole::create([
        'group_id' => $this->group1->id,
        'student_id' => $this->teacher->id,
        'role' => 'assistant_teacher',
    ]);

    // Create a student with some initial coins
    $this->student = Student::factory()->create([
        'name' => 'Student',
        'group' => 'group1',
        'coins' => 100,
    ]);

    // Create initial record to give student 100 coins
    Record::create([
        'student_id' => $this->student->id,
        'points' => 100,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);

    $this->student->refresh();
});

it('successfully grants bonus coins when teacher has permission', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/grant-bonus-coins", [
        'coins' => 50,
        'description' => 'Great performance this week',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(201);
    $response->assertJson([
        'message' => 'Bonus coins granted successfully.',
        'granted_coins' => 50,
        'total_coins' => 150,
    ]);

    // Verify record was created
    $this->assertDatabaseHas('records', [
        'student_id' => $this->student->id,
        'points' => 50,
        'category' => 'bonus',
    ]);

    // Verify student coins were updated
    $this->student->refresh();
    expect($this->student->coins)->toBe(150);
});

it('fails when teacher is not assigned to the student\'s group', function () {
    // Create a teacher assigned to group2 (not the student's group)
    $otherTeacher = Student::factory()->create([
        'name' => 'Other Teacher',
        'group' => 'group2',
    ]);
    GroupTeacherRole::create([
        'group_id' => $this->group2->id,
        'student_id' => $otherTeacher->id,
        'role' => 'assistant_teacher',
    ]);

    $this->actingAs($otherTeacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/grant-bonus-coins", [
        'coins' => 50,
        'description' => 'Great performance',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(403);

    // Verify no record was created
    $this->assertDatabaseMissing('records', [
        'student_id' => $this->student->id,
        'category' => 'bonus',
    ]);

    // Verify student coins were not changed
    $this->student->refresh();
    expect($this->student->coins)->toBe(100);
});

it('includes teacher information in the record details', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/grant-bonus-coins", [
        'coins' => 25,
        'description' => 'Excellent behavior',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(201);

    // Verify record was created with teacher info in details
    $record = Record::where('student_id', $this->student->id)
        ->where('category', 'bonus')
        ->first();

    expect($record)->not->toBeNull();
    expect($record->details)->toContain('Excellent behavior');
    expect($record->details)->toContain('by: Teacher');
    expect($record->details)->toContain('ID: ' . $this->teacher->id);
});

it('fails when coins field is missing', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/grant-bonus-coins", [
        'description' => 'Great work',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['coins']);
});

it('fails when coins is not an integer', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/grant-bonus-coins", [
        'coins' => 'fifty',
        'description' => 'Great work',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['coins']);
});

it('fails when coins is less than 1', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/grant-bonus-coins", [
        'coins' => 0,
        'description' => 'Great work',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['coins']);
});

it('fails when coins is negative', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/grant-bonus-coins", [
        'coins' => -10,
        'description' => 'Great work',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['coins']);
});

it('fails when date field is missing', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/grant-bonus-coins", [
        'coins' => 50,
        'description' => 'Great work',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['date']);
});

it('fails when date is not a valid date', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/grant-bonus-coins", [
        'coins' => 50,
        'description' => 'Great work',
        'date' => 'not-a-date',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['date']);
});

it('succeeds when description is not provided', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/grant-bonus-coins", [
        'coins' => 50,
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(201);

    // Verify record was created with default description and teacher info
    $record = Record::where('student_id', $this->student->id)
        ->where('category', 'bonus')
        ->first();

    expect($record)->not->toBeNull();
    expect($record->details)->toContain('Bonus coins');
    expect($record->details)->toContain('by: Teacher');
    expect($record->details)->toContain('ID: ' . $this->teacher->id);
});

it('can grant large amounts of bonus coins', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/grant-bonus-coins", [
        'coins' => 1000,
        'description' => 'Outstanding achievement',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(201);
    $response->assertJson([
        'granted_coins' => 1000,
        'total_coins' => 1100,
    ]);

    $this->student->refresh();
    expect($this->student->coins)->toBe(1100);
});

it('does not update xp when granting bonus', function () {
    $this->actingAs($this->teacher, 'student');

    $initialXp = $this->student->xp;

    $response = $this->postJson("/api/students/{$this->student->id}/grant-bonus-coins", [
        'coins' => 75,
        'description' => 'Bonus for hard work',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(201);

    $this->student->refresh();
    // XP should NOT change when granting bonus coins
    expect($this->student->xp)->toEqual($initialXp);
    // But coins should increase
    expect($this->student->coins)->toBe(175);
});

it('creates a record with positive points for bonus category', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/grant-bonus-coins", [
        'coins' => 30,
        'description' => 'Bonus reward',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(201);

    $record = Record::where('student_id', $this->student->id)
        ->where('category', 'bonus')
        ->first();

    expect($record)->not->toBeNull();
    expect($record->points)->toBe(30);
    expect($record->points)->toBeGreaterThan(0);
});

it('fails when description exceeds maximum length', function () {
    $this->actingAs($this->teacher, 'student');

    $longDescription = str_repeat('a', 501); // 501 characters

    $response = $this->postJson("/api/students/{$this->student->id}/grant-bonus-coins", [
        'coins' => 50,
        'description' => $longDescription,
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['description']);
});
