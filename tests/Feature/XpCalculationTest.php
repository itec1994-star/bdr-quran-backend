<?php

use App\Models\Record;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->student = Student::factory()->create([
        'name' => 'Test Student',
        'coins' => 0,
        'xp' => 0,
        'idle' => false,
    ]);
});

it('recalculateXp returns SUM of xp_points from eligible records', function () {
    // Insert records directly to avoid triggering model events
    DB::table('records')->insert([
        [
            'student_id' => $this->student->id,
            'points' => 10,
            'xp_points' => 5,
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'student_id' => $this->student->id,
            'points' => 20,
            'xp_points' => 15,
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'student_id' => $this->student->id,
            'points' => 8,
            'xp_points' => 8,
            'category' => 'reading',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $xp = $this->student->recalculateXp();

    expect($xp)->toEqual(28); // 5 + 15 + 8
    expect($this->student->xp)->toEqual(28);
});

it('excludes bonus, redemption, rank_improvement, and rank_penalty from XP', function () {
    DB::table('records')->insert([
        [
            'student_id' => $this->student->id,
            'points' => 50,
            'xp_points' => 50,
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'student_id' => $this->student->id,
            'points' => 100,
            'xp_points' => 0,
            'category' => 'bonus',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'student_id' => $this->student->id,
            'points' => -30,
            'xp_points' => 0,
            'category' => 'redemption',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'student_id' => $this->student->id,
            'points' => 10,
            'xp_points' => 10,
            'category' => 'rank_improvement',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'student_id' => $this->student->id,
            'points' => -5,
            'xp_points' => -5,
            'category' => 'rank_penalty',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $xp = $this->student->recalculateXp();

    // Only the quran record's xp_points (50) should count
    expect($xp)->toEqual(50);
});

it('floors XP at zero when sum would be negative', function () {
    DB::table('records')->insert([
        [
            'student_id' => $this->student->id,
            'points' => 10,
            'xp_points' => 10,
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'student_id' => $this->student->id,
            'points' => 0,
            'xp_points' => -50,
            'category' => 'quran',
            'date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $xp = $this->student->recalculateXp();

    expect($xp)->toEqual(0);
    expect($this->student->xp)->toEqual(0);
});

it('Record::create correctly updates XP via SUM', function () {
    // Create first record
    Record::create([
        'student_id' => $this->student->id,
        'points' => 20,
        'xp_points' => 15,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(15);

    // Create second record
    Record::create([
        'student_id' => $this->student->id,
        'points' => 30,
        'xp_points' => 25,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(40); // 15 + 25
});

it('soft-deleting a record recalculates XP correctly', function () {
    // Create two records
    $record1 = Record::create([
        'student_id' => $this->student->id,
        'points' => 20,
        'xp_points' => 15,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);

    $record2 = Record::create([
        'student_id' => $this->student->id,
        'points' => 30,
        'xp_points' => 25,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(40); // 15 + 25

    // Soft-delete the first record
    $record1->delete();

    $this->student->refresh();
    expect($this->student->xp)->toEqual(25); // Only record2 remains
});

it('XP never goes negative after freeze deduction', function () {
    // Simulate a scenario where freeze deducts more XP than earned
    // Student earned 10 XP
    Record::create([
        'student_id' => $this->student->id,
        'points' => 10,
        'xp_points' => 10,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(10);

    // Freeze deduction of -50 XP (more than earned, simulating threshold mismatch)
    Record::create([
        'student_id' => $this->student->id,
        'points' => 0,
        'xp_points' => -50,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);

    $this->student->refresh();
    // XP should be floored at 0, not -40
    expect($this->student->xp)->toEqual(0);
});

it('XP is correct after freeze and revival cycle', function () {
    // Student earns 100 XP from repeats
    Record::create([
        'student_id' => $this->student->id,
        'points' => 100,
        'xp_points' => 100,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(100);

    // Freeze deduction: -80 XP
    Record::create([
        'student_id' => $this->student->id,
        'points' => 0,
        'xp_points' => -80,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(20); // 100 - 80

    // Revival: student earns 50 XP from new repeats
    Record::create([
        'student_id' => $this->student->id,
        'points' => 50,
        'xp_points' => 50,
        'category' => 'quran',
        'date' => now()->format('Y-m-d'),
    ]);

    $this->student->refresh();
    expect($this->student->xp)->toEqual(70); // 100 - 80 + 50
});

it('recalculateXp does not call save', function () {
    DB::table('records')->insert([
        'student_id' => $this->student->id,
        'points' => 10,
        'xp_points' => 10,
        'category' => 'quran',
        'date' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->student->recalculateXp();

    // The in-memory value should be updated
    expect($this->student->xp)->toEqual(10);

    // But the database should still have the old value (0)
    $dbStudent = Student::find($this->student->id);
    expect($dbStudent->xp)->toEqual(0);
});

it('excludes soft-deleted records from XP calculation', function () {
    // Create a record and then soft-delete it
    DB::table('records')->insert([
        'student_id' => $this->student->id,
        'points' => 50,
        'xp_points' => 50,
        'category' => 'quran',
        'date' => now(),
        'deleted_at' => now(), // soft-deleted
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('records')->insert([
        'student_id' => $this->student->id,
        'points' => 30,
        'xp_points' => 30,
        'category' => 'quran',
        'date' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $xp = $this->student->recalculateXp();

    // Only the non-deleted record should count
    expect($xp)->toEqual(30);
});
