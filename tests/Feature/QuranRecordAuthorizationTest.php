<?php

use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\QuranRecord;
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

    // Create student in group1 (teacher's assigned group)
    $this->studentInGroup1 = Student::factory()->create([
        'name' => 'Student Group1',
        'group' => 'group1',
        'coins' => 0,
        'xp' => 0,
    ]);

    // Create student in group2 (teacher is NOT assigned to this group)
    $this->studentInGroup2 = Student::factory()->create([
        'name' => 'Student Group2',
        'group' => 'group2',
        'coins' => 0,
        'xp' => 0,
    ]);
});

// ==================== STORE ====================

it('allows teacher to store quran records for students in their assigned group', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson('/api/quran-records', [
        [
            'student_id' => $this->studentInGroup1->id,
            'new_pages' => 2,
            'old_pages' => 1,
            'name' => 'Test Surah',
            'date' => now()->format('Y-m-d'),
            'status' => 'accepted',
        ],
    ]);

    $response->assertStatus(200);
    $this->assertDatabaseHas('quran_records', [
        'student_id' => $this->studentInGroup1->id,
    ]);
});

it('prevents teacher from storing quran records for students outside their assigned group', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson('/api/quran-records', [
        [
            'student_id' => $this->studentInGroup2->id,
            'new_pages' => 2,
            'old_pages' => 1,
            'name' => 'Test Surah',
            'date' => now()->format('Y-m-d'),
            'status' => 'accepted',
        ],
    ]);

    $response->assertStatus(403);
    $response->assertJson([
        'message' => 'You are not allowed to add records for this student\'s group.',
    ]);
    $this->assertDatabaseMissing('quran_records', [
        'student_id' => $this->studentInGroup2->id,
    ]);
});

it('prevents teacher from storing batch quran records when any student is outside their assigned group', function () {
    $this->actingAs($this->teacher, 'student');

    $response = $this->postJson('/api/quran-records', [
        [
            'student_id' => $this->studentInGroup1->id,
            'new_pages' => 2,
            'old_pages' => 1,
            'name' => 'Test Surah',
            'date' => now()->format('Y-m-d'),
            'status' => 'accepted',
        ],
        [
            'student_id' => $this->studentInGroup2->id,
            'new_pages' => 3,
            'old_pages' => 2,
            'name' => 'Test Surah 2',
            'date' => now()->format('Y-m-d'),
            'status' => 'accepted',
        ],
    ]);

    $response->assertStatus(403);
    // Neither record should be created since authorization fails before service call
    $this->assertDatabaseMissing('quran_records', [
        'student_id' => $this->studentInGroup1->id,
    ]);
    $this->assertDatabaseMissing('quran_records', [
        'student_id' => $this->studentInGroup2->id,
    ]);
});

// ==================== UPDATE ====================

it('allows teacher to update quran records for students in their assigned group', function () {
    $this->actingAs($this->teacher, 'student');

    // Create a quran record for student in group1
    $record = Record::create([
        'student_id' => $this->studentInGroup1->id,
        'points' => 10,
        'xp_points' => 0,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);
    $quranRecord = QuranRecord::create([
        'student_id' => $this->studentInGroup1->id,
        'record_id' => $record->id,
        'new_pages' => 2,
        'old_pages' => 1,
        'name' => 'Test Surah',
        'date' => now()->format('Y-m-d'),
        'status' => 'accepted',
        'points' => 10,
    ]);

    $response = $this->putJson("/api/quran-records/{$quranRecord->id}", [
        'student_id' => $this->studentInGroup1->id,
        'new_pages' => 5,
        'old_pages' => 3,
        'name' => 'Test Surah',
        'date' => now()->format('Y-m-d'),
        'status' => 'accepted',
    ]);

    $response->assertStatus(200);
});

it('prevents teacher from updating quran records for students outside their assigned group', function () {
    $this->actingAs($this->teacher, 'student');

    // Create a quran record for student in group2
    $record = Record::create([
        'student_id' => $this->studentInGroup2->id,
        'points' => 10,
        'xp_points' => 0,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);
    $quranRecord = QuranRecord::create([
        'student_id' => $this->studentInGroup2->id,
        'record_id' => $record->id,
        'new_pages' => 2,
        'old_pages' => 1,
        'name' => 'Test Surah',
        'date' => now()->format('Y-m-d'),
        'status' => 'accepted',
        'points' => 10,
    ]);

    $response = $this->putJson("/api/quran-records/{$quranRecord->id}", [
        'student_id' => $this->studentInGroup2->id,
        'new_pages' => 5,
        'old_pages' => 3,
        'name' => 'Test Surah',
        'date' => now()->format('Y-m-d'),
        'status' => 'accepted',
    ]);

    $response->assertStatus(403);
    $response->assertJson([
        'message' => 'You are not allowed to add records for this student\'s group.',
    ]);
});

// ==================== UPDATE DRAFT ====================

it('allows teacher to update draft quran records for students in their assigned group', function () {
    $this->actingAs($this->teacher, 'student');

    // Create a draft quran record for student in group1
    $record = Record::create([
        'student_id' => $this->studentInGroup1->id,
        'points' => 0,
        'xp_points' => 0,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);
    $quranRecord = QuranRecord::create([
        'student_id' => $this->studentInGroup1->id,
        'record_id' => $record->id,
        'new_pages' => 2,
        'old_pages' => 1,
        'name' => 'Test Surah',
        'date' => now()->format('Y-m-d'),
        'status' => 'draft',
        'type' => 'home',
        'points' => 0,
    ]);

    $response = $this->patchJson("/api/quran-records/draft/{$quranRecord->id}", [
        'student_id' => $this->studentInGroup1->id,
        'new_pages' => 2,
        'old_pages' => 1,
        'name' => 'Test Surah',
        'date' => now()->format('Y-m-d'),
        'status' => 'accepted',
    ]);

    $response->assertStatus(200);
});

it('prevents teacher from updating draft quran records for students outside their assigned group', function () {
    $this->actingAs($this->teacher, 'student');

    // Create a draft quran record for student in group2
    $record = Record::create([
        'student_id' => $this->studentInGroup2->id,
        'points' => 0,
        'xp_points' => 0,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);
    $quranRecord = QuranRecord::create([
        'student_id' => $this->studentInGroup2->id,
        'record_id' => $record->id,
        'new_pages' => 2,
        'old_pages' => 1,
        'name' => 'Test Surah',
        'date' => now()->format('Y-m-d'),
        'status' => 'draft',
        'type' => 'home',
        'points' => 0,
    ]);

    $response = $this->patchJson("/api/quran-records/draft/{$quranRecord->id}", [
        'student_id' => $this->studentInGroup2->id,
        'new_pages' => 2,
        'old_pages' => 1,
        'name' => 'Test Surah',
        'date' => now()->format('Y-m-d'),
        'status' => 'accepted',
    ]);

    $response->assertStatus(403);
    $response->assertJson([
        'message' => 'You are not allowed to add records for this student\'s group.',
    ]);
});

// ==================== DESTROY ====================

it('allows teacher to destroy quran records for students in their assigned group', function () {
    $this->actingAs($this->teacher, 'student');

    // Create a quran record for student in group1
    $record = Record::create([
        'student_id' => $this->studentInGroup1->id,
        'points' => 10,
        'xp_points' => 0,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);
    $quranRecord = QuranRecord::create([
        'student_id' => $this->studentInGroup1->id,
        'record_id' => $record->id,
        'new_pages' => 2,
        'old_pages' => 1,
        'name' => 'Test Surah',
        'date' => now()->format('Y-m-d'),
        'status' => 'accepted',
        'points' => 10,
    ]);

    $response = $this->deleteJson("/api/quran-records/{$quranRecord->id}");

    $response->assertStatus(200);
    $this->assertDatabaseMissing('quran_records', [
        'id' => $quranRecord->id,
    ]);
});

it('prevents teacher from destroying quran records for students outside their assigned group', function () {
    $this->actingAs($this->teacher, 'student');

    // Create a quran record for student in group2
    $record = Record::create([
        'student_id' => $this->studentInGroup2->id,
        'points' => 10,
        'xp_points' => 0,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);
    $quranRecord = QuranRecord::create([
        'student_id' => $this->studentInGroup2->id,
        'record_id' => $record->id,
        'new_pages' => 2,
        'old_pages' => 1,
        'name' => 'Test Surah',
        'date' => now()->format('Y-m-d'),
        'status' => 'accepted',
        'points' => 10,
    ]);

    $response = $this->deleteJson("/api/quran-records/{$quranRecord->id}");

    $response->assertStatus(403);
    $response->assertJson([
        'message' => 'You are not allowed to add records for this student\'s group.',
    ]);
    // Record should still exist
    $this->assertDatabaseHas('quran_records', [
        'id' => $quranRecord->id,
    ]);
});

// ==================== BULK DESTROY ====================

it('allows teacher to bulk destroy quran records for students in their assigned group', function () {
    $this->actingAs($this->teacher, 'student');

    // Create two quran records for student in group1
    $record1 = Record::create([
        'student_id' => $this->studentInGroup1->id,
        'points' => 10,
        'xp_points' => 0,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);
    $quranRecord1 = QuranRecord::create([
        'student_id' => $this->studentInGroup1->id,
        'record_id' => $record1->id,
        'new_pages' => 2,
        'old_pages' => 1,
        'name' => 'Test Surah 1',
        'date' => now()->format('Y-m-d'),
        'status' => 'accepted',
        'points' => 10,
    ]);

    $record2 = Record::create([
        'student_id' => $this->studentInGroup1->id,
        'points' => 10,
        'xp_points' => 0,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);
    $quranRecord2 = QuranRecord::create([
        'student_id' => $this->studentInGroup1->id,
        'record_id' => $record2->id,
        'new_pages' => 3,
        'old_pages' => 2,
        'name' => 'Test Surah 2',
        'date' => now()->format('Y-m-d'),
        'status' => 'accepted',
        'points' => 10,
    ]);

    $response = $this->deleteJson('/api/quran-records/bulk-delete', [
        'ids' => [$quranRecord1->id, $quranRecord2->id],
    ]);

    $response->assertStatus(200);
    $this->assertDatabaseMissing('quran_records', ['id' => $quranRecord1->id]);
    $this->assertDatabaseMissing('quran_records', ['id' => $quranRecord2->id]);
});

it('prevents teacher from bulk destroying quran records when any student is outside their assigned group', function () {
    $this->actingAs($this->teacher, 'student');

    // Create a quran record for student in group1
    $record1 = Record::create([
        'student_id' => $this->studentInGroup1->id,
        'points' => 10,
        'xp_points' => 0,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);
    $quranRecord1 = QuranRecord::create([
        'student_id' => $this->studentInGroup1->id,
        'record_id' => $record1->id,
        'new_pages' => 2,
        'old_pages' => 1,
        'name' => 'Test Surah 1',
        'date' => now()->format('Y-m-d'),
        'status' => 'accepted',
        'points' => 10,
    ]);

    // Create a quran record for student in group2
    $record2 = Record::create([
        'student_id' => $this->studentInGroup2->id,
        'points' => 10,
        'xp_points' => 0,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);
    $quranRecord2 = QuranRecord::create([
        'student_id' => $this->studentInGroup2->id,
        'record_id' => $record2->id,
        'new_pages' => 3,
        'old_pages' => 2,
        'name' => 'Test Surah 2',
        'date' => now()->format('Y-m-d'),
        'status' => 'accepted',
        'points' => 10,
    ]);

    $response = $this->deleteJson('/api/quran-records/bulk-delete', [
        'ids' => [$quranRecord1->id, $quranRecord2->id],
    ]);

    $response->assertStatus(403);
    $response->assertJson([
        'message' => 'You are not allowed to add records for this student\'s group.',
    ]);
    // Neither record should be deleted since authorization fails before service call
    $this->assertDatabaseHas('quran_records', ['id' => $quranRecord1->id]);
    $this->assertDatabaseHas('quran_records', ['id' => $quranRecord2->id]);
});
