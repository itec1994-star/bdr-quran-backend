<?php

use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\QuranSurah;
use App\Models\Record;
use App\Models\Repeat;
use App\Models\RepeatRecord;
use App\Models\Student;
use App\Services\QuranRecordService;
use App\Services\RepeatRecordService;
use Database\Seeders\QuranSurahSeeder;

/*
|--------------------------------------------------------------------------
| XP Endpoint Tests
|--------------------------------------------------------------------------
|
| Tests that XP is correctly calculated (SUM-based, floored at 0)
| through all API endpoints and service methods that create, update,
| or delete records.
|
| Config: reward.xp.repeat=1, reward.xp.new=0, reward.xp.old=0
|
*/

beforeEach(function () {
    $this->seed(QuranSurahSeeder::class);

    $this->group = Group::factory()->create(['name' => 'Test Group']);

    $this->student = Student::factory()->create([
        'name' => 'Test Student',
        'group' => 'Test Group',
        'coins' => 0,
        'xp' => 0,
        'idle' => false,
    ]);

    $this->teacher = Student::factory()->create([
        'name' => 'Teacher',
        'group' => 'Test Group',
    ]);

    GroupTeacherRole::create([
        'group_id' => $this->group->id,
        'student_id' => $this->teacher->id,
        'role' => 'assistant_teacher',
    ]);

    $this->actingAs($this->teacher, 'student');
});

// ---------------------------------------------------------------
// Repeat record endpoints (main source of XP)
// ---------------------------------------------------------------

it('repeat record store via API correctly updates XP', function () {
    $surah = QuranSurah::find(1); // 10 pages

    $response = $this->post(route('repeat-record.store', ['student' => $this->student]), [
        [
            'id' => -1,
            'name' => $surah->name,
            'repeats' => 5,
            'last_repeat' => now(),
            'mark' => 9,
            'method' => 'l',
            'status' => 'accepted',
        ],
    ]);

    $response->assertSuccessful();

    $this->student->refresh();

    // 5 repeats * 10 pages * 1 (xp.repeat) = 50 XP
    expect($this->student->xp)->toEqual(50);
});

it('repeat record delete via API correctly recalculates XP', function () {
    $surah = QuranSurah::find(1); // 10 pages

    // Create a repeat record
    $this->post(route('repeat-record.store', ['student' => $this->student]), [
        [
            'id' => -1,
            'name' => $surah->name,
            'repeats' => 5,
            'last_repeat' => now(),
            'mark' => 9,
            'method' => 'l',
            'status' => 'accepted',
        ],
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(50);

    // Delete the repeat record
    $repeatRecord = RepeatRecord::where('student_id', $this->student->id)
        ->orderBy('id', 'desc')
        ->first();

    $repeatRecordService = app(RepeatRecordService::class);
    $repeatRecordService->delete($repeatRecord);

    $this->student->refresh();

    // XP should be back to 0 after deletion
    expect($this->student->xp)->toEqual(0);
});

it('repeat record update via API correctly recalculates XP', function () {
    $surah = QuranSurah::find(1); // 10 pages

    // Create a repeat record with 5 repeats (50 XP)
    $this->post(route('repeat-record.store', ['student' => $this->student]), [
        [
            'id' => -1,
            'name' => $surah->name,
            'repeats' => 5,
            'last_repeat' => now(),
            'mark' => 9,
            'method' => 'l',
            'status' => 'accepted',
        ],
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(50);

    // Update to 10 repeats
    $repeatRecord = RepeatRecord::where('student_id', $this->student->id)
        ->orderBy('id', 'desc')
        ->first();

    $response = $this->putJson("/api/repeat-records/{$repeatRecord->id}", [
        'repeat_id' => $repeatRecord->repeat_id,
        'name' => $surah->name,
        'repeats' => 10,
        'date' => now()->format('Y-m-d'),
        'mark' => 10,
        'notes' => null,
        'method' => 'l',
        'status' => 'accepted',
    ]);

    $response->assertSuccessful();

    $this->student->refresh();

    // 10 repeats * 10 pages * 1 = 100 XP
    expect($this->student->xp)->toEqual(100);
});

it('repeat record with non-accepted status does not affect XP', function () {
    $surah = QuranSurah::find(1);

    $response = $this->post(route('repeat-record.store', ['student' => $this->student]), [
        [
            'id' => -1,
            'name' => $surah->name,
            'repeats' => 5,
            'last_repeat' => now(),
            'mark' => 9,
            'method' => 'l',
            'status' => 'declined',
        ],
    ]);

    $response->assertSuccessful();

    $this->student->refresh();

    // Non-accepted repeat records should not create XP-affecting records
    expect($this->student->xp)->toEqual(0);
});

it('multiple repeat records correctly sum XP', function () {
    $surah1 = QuranSurah::find(1); // 10 pages
    $surah2 = QuranSurah::find(2); // different surah

    // Create first repeat
    $this->post(route('repeat-record.store', ['student' => $this->student]), [
        [
            'id' => -1,
            'name' => $surah1->name,
            'repeats' => 3,
            'last_repeat' => now(),
            'mark' => 9,
            'method' => 'l',
            'status' => 'accepted',
        ],
    ]);

    $this->student->refresh();
    $xpAfterFirst = $this->student->xp;

    // Create second repeat for different surah
    $this->post(route('repeat-record.store', ['student' => $this->student]), [
        [
            'id' => -1,
            'name' => $surah2->name,
            'repeats' => 2,
            'last_repeat' => now(),
            'mark' => 8,
            'method' => 'l',
            'status' => 'accepted',
        ],
    ]);

    $this->student->refresh();

    // XP should be sum of both repeat records
    $surah2Pages = QuranSurah::getSurahPages($surah2->name);
    $expectedSecondXp = (int) (2 * $surah2Pages * config('reward.xp.repeat'));
    expect($this->student->xp)->toEqual($xpAfterFirst + $expectedSecondXp);
});

// ---------------------------------------------------------------
// Quran record endpoints (hifz - new/old pages)
// ---------------------------------------------------------------

it('quran record create via service does not affect XP when xp config is 0', function () {
    $quranRecordService = app(QuranRecordService::class);

    $quranRecordService->create([
        [
            'student_id' => $this->student->id,
            'new_pages' => 5,
            'old_pages' => 3,
            'name' => 'Test Surah',
            'date' => now()->format('Y-m-d'),
            'status' => 'accepted',
        ],
    ]);

    $this->student->refresh();

    // reward.xp.new=0 and reward.xp.old=0, so XP should remain 0
    expect($this->student->xp)->toEqual(0);
    // But coins should be updated: (5 * 6) + (3 * 2) = 36
    expect($this->student->coins)->toBe(36);
});

it('quran record delete via service recalculates XP correctly', function () {
    // First give the student some XP via a direct record
    Record::create([
        'student_id' => $this->student->id,
        'points' => 50,
        'xp_points' => 50,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(50);

    // Create a quran record (0 XP since xp.new/old=0)
    $quranRecordService = app(QuranRecordService::class);
    $createdRecords = $quranRecordService->create([
        [
            'student_id' => $this->student->id,
            'new_pages' => 2,
            'old_pages' => 1,
            'name' => 'Test Surah',
            'date' => now()->format('Y-m-d'),
            'status' => 'accepted',
        ],
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(50); // Unchanged (0 XP from quran)

    // Delete the quran record
    $quranRecordService->delete($createdRecords[0]);

    $this->student->refresh();
    // XP should still be 50 (deleting a 0-XP record changes nothing)
    expect($this->student->xp)->toEqual(50);
});

it('quran record update via service recalculates XP correctly', function () {
    // Create a quran record
    $quranRecordService = app(QuranRecordService::class);
    $createdRecords = $quranRecordService->create([
        [
            'student_id' => $this->student->id,
            'new_pages' => 5,
            'old_pages' => 3,
            'name' => 'Test Surah',
            'date' => now()->format('Y-m-d'),
            'status' => 'accepted',
        ],
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(0); // 0 XP (xp.new/old=0)

    // Update to more pages
    $quranRecordService->update($createdRecords[0], [
        'student_id' => $this->student->id,
        'new_pages' => 10,
        'old_pages' => 5,
        'name' => 'Test Surah',
        'date' => now()->format('Y-m-d'),
        'status' => 'accepted',
    ]);

    $this->student->refresh();
    // XP should still be 0 (xp.new=0 and xp.old=0)
    expect($this->student->xp)->toEqual(0);
});

// ---------------------------------------------------------------
// Bonus coins endpoint
// ---------------------------------------------------------------

it('granting bonus coins does not affect XP', function () {
    // Give student some initial XP
    Record::create([
        'student_id' => $this->student->id,
        'points' => 100,
        'xp_points' => 100,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(100);

    $response = $this->postJson("/api/students/{$this->student->id}/grant-bonus-coins", [
        'coins' => 50,
        'description' => 'Bonus',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(201);

    $this->student->refresh();
    // XP must not change (bonus is excluded from XP)
    expect($this->student->xp)->toEqual(100);
    // Coins should increase
    expect($this->student->coins)->toBe(150);
});

// ---------------------------------------------------------------
// Redeem coins endpoint
// ---------------------------------------------------------------

it('redeeming coins does not affect XP', function () {
    // Give student coins and XP
    Record::create([
        'student_id' => $this->student->id,
        'points' => 100,
        'xp_points' => 100,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(100);
    expect($this->student->coins)->toBe(100);

    $response = $this->postJson("/api/students/{$this->student->id}/redeem-coins", [
        'coins' => 30,
        'description' => 'Redeem',
        'date' => now()->format('Y-m-d'),
    ]);

    $response->assertStatus(201);

    $this->student->refresh();
    // XP must not change (redemption is excluded from XP)
    expect($this->student->xp)->toEqual(100);
    // Coins should decrease
    expect($this->student->coins)->toBe(70);
});

// ---------------------------------------------------------------
// Record::create() with explicit xp_points
// ---------------------------------------------------------------

it('Record::create with xp_points correctly sets student XP', function () {
    Record::create([
        'student_id' => $this->student->id,
        'points' => 30,
        'xp_points' => 20,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(20);
    expect($this->student->coins)->toBe(30);
});

// ---------------------------------------------------------------
// Record update xp_points sync
// ---------------------------------------------------------------

it('Record::update preserves xp_points when only points is provided', function () {
    $record = Record::create([
        'student_id' => $this->student->id,
        'points' => 30,
        'xp_points' => 30,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(30);

    // Update only points — xp_points should NOT be overwritten
    $record->update([
        'points' => 50,
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(30); // XP stays the same

    $record->refresh();
    expect($record->xp_points)->toEqual(30); // xp_points preserved
});

it('Record::update keeps xp_points independent when explicitly provided', function () {
    $record = Record::create([
        'student_id' => $this->student->id,
        'points' => 30,
        'xp_points' => 30,
        'category' => 'quran',
        'date' => now(),
    ]);

    // Update both points and xp_points independently
    $record->update([
        'points' => 50,
        'xp_points' => 10,
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(10);
    expect($this->student->coins)->toBe(50);
});

// ---------------------------------------------------------------
// Record soft-delete recalculates XP
// ---------------------------------------------------------------

it('soft-deleting a record recalculates XP from remaining records', function () {
    $record1 = Record::create([
        'student_id' => $this->student->id,
        'points' => 30,
        'xp_points' => 30,
        'category' => 'quran',
        'date' => now(),
    ]);

    Record::create([
        'student_id' => $this->student->id,
        'points' => 20,
        'xp_points' => 20,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(50);

    // Soft-delete the first record
    $record1->delete();

    $this->student->refresh();
    // Only the second record's XP remains
    expect($this->student->xp)->toEqual(20);
});

// ---------------------------------------------------------------
// XP floor at zero
// ---------------------------------------------------------------

it('XP floors at zero when negative records would make it negative', function () {
    // Create a small positive record
    Record::create([
        'student_id' => $this->student->id,
        'points' => 10,
        'xp_points' => 10,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(10);

    // Create a large negative record (simulating freeze deduction)
    Record::create([
        'student_id' => $this->student->id,
        'points' => -50,
        'xp_points' => -50,
        'category' => 'quran',
        'date' => now(),
    ]);

    $this->student->refresh();
    // XP should floor at 0, not go to -40
    expect($this->student->xp)->toEqual(0);
});

// ---------------------------------------------------------------
// Mixed category records
// ---------------------------------------------------------------

it('XP only counts eligible categories ignoring bonus and redemption', function () {
    // Create a quran record (affects XP)
    Record::create([
        'student_id' => $this->student->id,
        'points' => 100,
        'xp_points' => 100,
        'category' => 'quran',
        'date' => now(),
    ]);

    // Create a bonus record (does NOT affect XP)
    Record::create([
        'student_id' => $this->student->id,
        'points' => 50,
        'xp_points' => 0,
        'category' => 'bonus',
        'date' => now(),
    ]);

    // Create a redemption record (does NOT affect XP)
    Record::create([
        'student_id' => $this->student->id,
        'points' => -30,
        'xp_points' => 0,
        'category' => 'redemption',
        'date' => now(),
    ]);

    $this->student->refresh();
    // XP should only count quran (100), not bonus or redemption
    expect($this->student->xp)->toEqual(100);
    // Coins should count all: 100 + 50 - 30 = 120
    expect($this->student->coins)->toBe(120);
});

// ---------------------------------------------------------------
// Repeat record via API: complete lifecycle
// ---------------------------------------------------------------

it('repeat record full lifecycle: create → update → delete maintains correct XP', function () {
    $surah = QuranSurah::find(1); // 10 pages

    // Step 1: Create repeat record (5 repeats = 50 XP)
    $this->post(route('repeat-record.store', ['student' => $this->student]), [
        [
            'id' => -1,
            'name' => $surah->name,
            'repeats' => 5,
            'last_repeat' => now(),
            'mark' => 9,
            'method' => 'l',
            'status' => 'accepted',
        ],
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(50);

    // Step 2: Update to 8 repeats (adds 3 more = 80 XP total)
    $repeatRecord = RepeatRecord::where('student_id', $this->student->id)
        ->orderBy('id', 'desc')
        ->first();

    $this->putJson("/api/repeat-records/{$repeatRecord->id}", [
        'repeat_id' => $repeatRecord->repeat_id,
        'name' => $surah->name,
        'repeats' => 8,
        'date' => now()->format('Y-m-d'),
        'mark' => 10,
        'notes' => null,
        'method' => 'l',
        'status' => 'accepted',
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(80);

    // Step 3: Delete the repeat record
    $repeatRecordService = app(RepeatRecordService::class);
    $repeatRecordService->delete($repeatRecord->fresh());

    $this->student->refresh();
    expect($this->student->xp)->toEqual(0);
});
