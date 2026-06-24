<?php

use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\Record;
use App\Models\Student;

beforeEach(function () {
    // Create groups
    $this->group1 = Group::factory()->create(['name' => 'group1']);
    $this->group2 = Group::factory()->create(['name' => 'group2']);

    // Create teacher assigned to group1 (can_add_records is now group-scoped via GroupTeacherRole)
    $this->teacher = Student::factory()->create([
        'name' => 'Teacher',
        'group' => 'group1',
        'coins' => 0,
        'xp' => 0,
    ]);

    // Assign teacher to group1
    GroupTeacherRole::create([
        'group_id' => $this->group1->id,
        'student_id' => $this->teacher->id,
        'role' => 'assistant_teacher',
    ]);

    // Create student in group1 with coins
    $this->student = Student::factory()->create([
        'name' => 'Student',
        'group' => 'group1',
        'coins' => 0,
        'xp' => 0,
    ]);

    // Give student some coins and xp
    Record::create([
        'student_id' => $this->student->id,
        'points' => 100,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->student->refresh();
});

it('successfully redeems coins when teacher has permission', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/redeem-coins", [
        'coins' => 50,
        'description' => 'Redeemed for a book',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(201);
    $response->assertJson([
        'message' => 'Coins redeemed successfully.',
        'redeemed_coins' => 50,
        'remaining_coins' => 50,
    ]);

    // Verify record was created
    $this->assertDatabaseHas('records', [
        'student_id' => $this->student->id,
        'points' => -50,
        'category' => 'redemption',
    ]);

    // Verify student coins were updated
    $this->student->refresh();
    expect($this->student->coins)->toBe(50);
    expect($this->student->xp)->toEqual(100); // Should not change (bonus doesn't affect xp)
});

it('fails when teacher is not assigned to the student\'s group', function () {
    // Create a teacher assigned to group2 (not the student's group)
    $otherTeacher = Student::factory()->create([
        'name' => 'Other Teacher',
        'group' => 'group2',
        'coins' => 0,
        'xp' => 0,
    ]);
    GroupTeacherRole::create([
        'group_id' => $this->group2->id,
        'student_id' => $otherTeacher->id,
        'role' => 'assistant_teacher',
    ]);

    $this->actingAs($otherTeacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/redeem-coins", [
        'coins' => 50,
        'description' => 'Redeemed for a book',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(403);
    $response->assertJson([
        'message' => 'You do not have permission to redeem coins.',
    ]);

    // Verify no record was created
    $this->assertDatabaseMissing('records', [
        'student_id' => $this->student->id,
        'category' => 'redemption',
    ]);
});

it('fails when student does not have enough coins', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/redeem-coins", [
        'coins' => 150, // Student only has 100
        'description' => 'Redeemed for a book',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(422);
    $response->assertJson([
        'message' => 'Student does not have enough coins to redeem.',
        'available_coins' => 100,
        'requested_coins' => 150,
    ]);

    // Verify no record was created
    $this->assertDatabaseMissing('records', [
        'student_id' => $this->student->id,
        'category' => 'redemption',
    ]);

    // Verify student coins were not changed
    $this->student->refresh();
    expect($this->student->coins)->toBe(100);
});

it('fails when coins field is missing', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/redeem-coins", [
        'description' => 'Redeemed for a book',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['coins']);
});

it('fails when coins is not an integer', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/redeem-coins", [
        'coins' => 'fifty',
        'description' => 'Redeemed for a book',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['coins']);
});

it('fails when coins is less than 1', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/redeem-coins", [
        'coins' => 0,
        'description' => 'Redeemed for a book',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['coins']);
});

it('fails when coins is negative', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/redeem-coins", [
        'coins' => -10,
        'description' => 'Redeemed for a book',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['coins']);
});

it('fails when date field is missing', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/redeem-coins", [
        'coins' => 50,
        'description' => 'Redeemed for a book',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['date']);
});

it('fails when date is not a valid date', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/redeem-coins", [
        'coins' => 50,
        'description' => 'Redeemed for a book',
        'date' => 'not-a-date',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['date']);
});

it('succeeds when description is not provided', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/redeem-coins", [
        'coins' => 50,
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(201);

    // Verify record was created with default description and teacher info
    $record = Record::where('student_id', $this->student->id)
        ->where('category', 'redemption')
        ->first();

    expect($record)->not->toBeNull();
    expect($record->details)->toContain('Coin redemption');
    expect($record->details)->toContain('by: Teacher');
    expect($record->details)->toContain('ID: ' . $this->teacher->id);
});

it('stores custom description when provided', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/redeem-coins", [
        'coins' => 50,
        'description' => 'Custom redemption description',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(201);

    // Verify record was created with custom description and teacher info
    $record = Record::where('student_id', $this->student->id)
        ->where('category', 'redemption')
        ->first();

    expect($record)->not->toBeNull();
    expect($record->details)->toContain('Custom redemption description');
    expect($record->details)->toContain('by: Teacher');
    expect($record->details)->toContain('ID: ' . $this->teacher->id);
});

it('can redeem all available coins', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/redeem-coins", [
        'coins' => 100, // All available coins
        'description' => 'Redeemed all coins',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(201);
    $response->assertJson([
        'remaining_coins' => 0,
    ]);

    $this->student->refresh();
    expect($this->student->coins)->toBe(0);
});

it('fails when trying to redeem exactly one more coin than available', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson("/api/students/{$this->student->id}/redeem-coins", [
        'coins' => 101, // One more than available
        'description' => 'Redeemed for a book',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(422);
    $response->assertJson([
        'message' => 'Student does not have enough coins to redeem.',
    ]);
});
