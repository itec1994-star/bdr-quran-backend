<?php

use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\QuranSurah;
use App\Models\Record;
use App\Models\Repeat;
use App\Models\RepeatRecord;
use App\Models\RepeatRewardSetting;
use App\Models\Student;
use Database\Seeders\QuranSurahSeeder;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| XP Bug Fix Tests
|--------------------------------------------------------------------------
|
| TDD tests for the 5 XP bugs identified during investigation.
| Each test is written to FAIL first (RED), then the fix makes it GREEN.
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

// =====================================================================
// Bug #1: addByRepeat uses $record->save() — not atomic with XP update
// =====================================================================

describe('Bug #1: addByRepeat atomicity', function () {
    it('addByRepeat creates record via Record::create for atomic XP updates', function () {
        $surah = QuranSurah::find(1);

        // Create a repeat with the service (which calls addByRepeat)
        $response = $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $surah->name,
                'repeats' => 3,
                'last_repeat' => now(),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $response->assertSuccessful();
        $this->student->refresh();

        $expectedXp = 3 * QuranSurah::getSurahPages($surah->name) * config('reward.xp.repeat');

        // The student XP should match the SUM of records
        $actualSum = (int) Record::where('student_id', $this->student->id)
            ->whereNotIn('category', ['bonus', 'redemption', 'rank_improvement', 'rank_penalty'])
            ->sum('xp_points');

        expect($this->student->xp)->toEqual(max(0, $actualSum))
            ->and($this->student->xp)->toEqual((int) $expectedXp);
    });

    it('student XP always matches record SUM after multiple addByRepeat calls', function () {
        $surah1 = QuranSurah::find(1);
        $surah2 = QuranSurah::find(2);

        // Create two repeats in separate calls
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $surah1->name,
                'repeats' => 2,
                'last_repeat' => now(),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $surah2->name,
                'repeats' => 3,
                'last_repeat' => now(),
                'mark' => 8,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $this->student->refresh();

        $actualSum = Record::where('student_id', $this->student->id)
            ->whereNotIn('category', ['bonus', 'redemption', 'rank_improvement', 'rank_penalty'])
            ->sum('xp_points');

        expect($this->student->xp)->toEqual((int) max(0, $actualSum));
    });
});

// =====================================================================
// Bug #2: Integer truncation — small surahs get 0 XP
// =====================================================================

describe('Bug #2: Small surah XP truncation', function () {
    it('repeat of a 0.5-page surah earns non-zero XP', function () {
        // Find a surah with 0.5 pages (e.g., الطارق, الأعلى, الشمس, etc.)
        $smallSurah = DB::table('quran_surahs')->where('pages', 0.5)->first();

        if (! $smallSurah) {
            $this->markTestSkipped('No 0.5-page surah found in test data');
        }

        $response = $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $smallSurah->name,
                'repeats' => 1,
                'last_repeat' => now(),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $response->assertSuccessful();
        $this->student->refresh();

        // 1 repeat * 0.5 pages * 1 XP/page = 0.5 XP
        // This MUST be > 0, not truncated to 0
        $record = Record::where('student_id', $this->student->id)
            ->where('category', 'quran')
            ->first();

        expect($record->xp_points)->toBeGreaterThan(0)
            ->and($this->student->xp)->toBeGreaterThan(0);
    });

    it('repeat of a 0.25-page surah earns non-zero XP', function () {
        $tinySurah = DB::table('quran_surahs')->where('pages', 0.25)->first();

        if (! $tinySurah) {
            $this->markTestSkipped('No 0.25-page surah found in test data');
        }

        $response = $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $tinySurah->name,
                'repeats' => 1,
                'last_repeat' => now(),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $response->assertSuccessful();
        $this->student->refresh();

        // 1 repeat * 0.25 pages * 1 XP/page = 0.25 XP
        // Must be stored as 0.25, not truncated to 0
        $record = Record::where('student_id', $this->student->id)
            ->where('category', 'quran')
            ->first();

        expect($record->xp_points)->toBeGreaterThan(0);
    });

    it('accumulated small surah XP is precise across multiple repeats', function () {
        $smallSurah = DB::table('quran_surahs')->where('pages', 0.5)->first();

        if (! $smallSurah) {
            $this->markTestSkipped('No 0.5-page surah found in test data');
        }

        // Create 3 separate repeat sessions for the same small surah
        $repeat = null;
        for ($i = 0; $i < 3; $i++) {
            $payload = [
                'name' => $smallSurah->name,
                'repeats' => 1,
                'last_repeat' => now()->addDays($i),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ];

            if ($repeat) {
                $payload['id'] = $repeat->id;
            } else {
                $payload['id'] = -1;
            }

            $this->post(route('repeat-record.store', ['student' => $this->student]), [$payload]);

            if (! $repeat) {
                $repeat = Repeat::where('student_id', $this->student->id)
                    ->where('name', $smallSurah->name)
                    ->first();
            }
        }

        $this->student->refresh();

        // 3 repeats * 0.5 pages * 1 XP = 1.5 XP total
        // Each record should store 0.5, SUM should be 1.5
        $totalXpInRecords = Record::where('student_id', $this->student->id)
            ->whereNotIn('category', ['bonus', 'redemption', 'rank_improvement', 'rank_penalty'])
            ->sum('xp_points');

        expect((float) $totalXpInRecords)->toEqual(1.5);
    });
});

// =====================================================================
// Bug #3: Negative repeats over-deduct (bypass capping)
// =====================================================================

describe('Bug #3: Negative repeat over-deduction', function () {
    beforeEach(function () {
        // Set up capping: threshold=5, period=7 days, restricted=1 per repeat
        RepeatRewardSetting::query()->delete();
        RepeatRewardSetting::create([
            'threshold_repeats' => 5,
            'period_days' => 7,
            'restricted_coins_per_repeat' => 1,
            'restricted_xp_per_repeat' => 1,
        ]);
    });

    it('updating capped repeat to reduce repeats deducts correct restricted amount', function () {
        $surah = QuranSurah::find(1); // 10 pages
        $surahPages = QuranSurah::getSurahPages($surah->name);

        // Create 8 repeats (5 full + 3 restricted)
        $response = $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $surah->name,
                'repeats' => 8,
                'last_repeat' => now(),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $response->assertSuccessful();
        $this->student->refresh();

        // Expected: 5 full * 10 pages * 1 + 3 restricted * 1 = 53 XP
        $fullXp = 5 * $surahPages * config('reward.xp.repeat');
        $restrictedXp = 3 * 1; // restricted_xp_per_repeat
        $expectedXp = (int) ($fullXp + $restrictedXp);
        expect($this->student->xp)->toEqual($expectedXp);

        // Now update: reduce from 8 to 6 repeats (remove 2 restricted repeats)
        $repeatRecord = RepeatRecord::where('student_id', $this->student->id)->first();

        $this->putJson("/api/repeat-records/{$repeatRecord->id}", [
            'repeat_id' => $repeatRecord->repeat_id,
            'name' => $surah->name,
            'repeats' => 6,
            'date' => now()->format('Y-m-d'),
            'mark' => 10,
            'notes' => null,
            'method' => 'l',
            'status' => 'accepted',
        ]);

        $this->student->refresh();

        // After removing 2 restricted repeats:
        // 5 full * 10 pages + 1 restricted * 1 = 51 XP
        // BUG: currently deducts 2 * 10 = 20 instead of 2 * 1 = 2
        $expectedAfterReduction = (int) (5 * $surahPages * config('reward.xp.repeat') + 1 * 1);
        expect($this->student->xp)->toEqual($expectedAfterReduction);
    });

    it('changing capped repeat from accepted to declined deducts correct amount', function () {
        $surah = QuranSurah::find(1);
        $surahPages = QuranSurah::getSurahPages($surah->name);

        // Create 8 repeats (5 full + 3 restricted)
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $surah->name,
                'repeats' => 8,
                'last_repeat' => now(),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $this->student->refresh();
        $xpBefore = $this->student->xp;

        // Add 4 more restricted repeats (within period)
        $repeat = Repeat::where('student_id', $this->student->id)->first();
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => $repeat->id,
                'name' => $surah->name,
                'repeats' => 4,
                'last_repeat' => now(),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $this->student->refresh();
        $xpAfterSecondBatch = $this->student->xp;
        // Second batch: 4 restricted * 1 = 4 XP
        expect($xpAfterSecondBatch)->toEqual($xpBefore + 4);

        // Now change second batch to declined
        $secondRepeatRecord = RepeatRecord::where('repeat_id', $repeat->id)
            ->orderBy('id', 'desc')
            ->first();

        $this->putJson("/api/repeat-records/{$secondRepeatRecord->id}", [
            'repeat_id' => $secondRepeatRecord->repeat_id,
            'name' => $surah->name,
            'repeats' => $secondRepeatRecord->repeats,
            'date' => $secondRepeatRecord->date,
            'mark' => $secondRepeatRecord->mark,
            'notes' => null,
            'method' => $secondRepeatRecord->method,
            'status' => 'declined',
        ]);

        $this->student->refresh();

        // Should be back to xpBefore (the 4 restricted XP removed)
        // BUG: currently deducts 4 * 10 = 40 instead of 4 * 1 = 4
        expect($this->student->xp)->toEqual($xpBefore);
    });
});

// =====================================================================
// Bug #4: Freeze over-deducts for capped repeats
// =====================================================================

describe('Bug #4: Freeze over-deduction', function () {
    beforeEach(function () {
        RepeatRewardSetting::query()->delete();
        RepeatRewardSetting::create([
            'threshold_repeats' => 5,
            'period_days' => 7,
            'restricted_coins_per_repeat' => 1,
            'restricted_xp_per_repeat' => 1,
        ]);
    });

    it('freeze deducts actual awarded XP, not full-rate recalculation', function () {
        $surah = QuranSurah::find(1); // 10 pages
        $surahPages = QuranSurah::getSurahPages($surah->name);

        // Create 8 repeats (5 full + 3 restricted)
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $surah->name,
                'repeats' => 8,
                'last_repeat' => now()->subDays(100), // far in the past to trigger freeze
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $this->student->refresh();
        $xpBefore = $this->student->xp;

        // Expected XP: 5*10 + 3*1 = 53
        $expectedXp = (int) (5 * $surahPages * config('reward.xp.repeat') + 3 * 1);
        expect($xpBefore)->toEqual($expectedXp);

        // Trigger freeze check
        $repeat = Repeat::where('student_id', $this->student->id)->first();
        $froze = $repeat->autoFreezeIfEligible();

        expect($froze)->toBeTrue();

        $this->student->refresh();

        // After freeze: XP should be 0 (all XP deducted)
        // The deduction should be exactly $xpBefore (53), not 8*10=80
        expect($this->student->xp)->toEqual(0);

        // Verify the deduction record has the correct amount
        $freezeRecord = Record::where('student_id', $this->student->id)
            ->where('xp_points', '<', 0)
            ->orderBy('id', 'desc')
            ->first();

        // The freeze deduction should be -53 (actual XP), not -80 (full rate)
        expect($freezeRecord->xp_points)->toEqual(-$expectedXp);
    });
});

// =====================================================================
// Bug #5: Record::update auto-sync xp_points = points
// =====================================================================

describe('Bug #5: Record update auto-sync', function () {
    it('updating points without xp_points does not overwrite XP with coin value', function () {
        // Create a record where coins and XP differ
        $record = Record::create([
            'student_id' => $this->student->id,
            'points' => 100,
            'xp_points' => 30,
            'category' => 'quran',
            'date' => now(),
        ]);

        $this->student->refresh();
        expect($this->student->xp)->toEqual(30);
        expect($this->student->coins)->toBe(100);

        // Update only points (coins changed, XP should NOT be overwritten)
        $record->update([
            'points' => 150,
        ]);

        $record->refresh();
        $this->student->refresh();

        // XP should remain 30, NOT be overwritten to 150
        expect($record->xp_points)->toEqual(30);
        expect($this->student->xp)->toEqual(30);
        expect($this->student->coins)->toBe(150);
    });
});
