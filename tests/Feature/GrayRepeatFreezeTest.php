<?php

use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\QuranSurah;
use App\Models\Record;
use App\Models\Repeat;
use App\Models\Student;
use App\Services\StudentRankingService;
use Database\Seeders\QuranSurahSeeder;

/*
|--------------------------------------------------------------------------
| Gray Repeat Freeze Tests
|--------------------------------------------------------------------------
|
| When a repeat becomes gray (frozen due to inactivity), it should:
| 1. Deduct the XP contributed by that repeat
| 2. Exclude frozen repeat counts from totals
| 3. Trigger ranking recalculation (system-wide and group)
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

    $this->surah = QuranSurah::find(1);
    $this->surahPages = QuranSurah::getSurahPages($this->surah->name);
});

// =====================================================================
// Artisan command: repeats:freeze-eligible
// =====================================================================

describe('Artisan command freezes eligible repeats', function () {
    it('freezes repeats past the gray threshold', function () {
        // Create repeat with last_repeat 25 days ago (threshold for <=10 reps is 21 days)
        $response = $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $this->surah->name,
                'repeats' => 5,
                'last_repeat' => now()->subDays(25),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);
        $response->assertSuccessful();

        $repeat = Repeat::where('student_id', $this->student->id)->first();
        expect($repeat->status)->toBe('ACTIVE');
        expect($repeat->repeats)->toBe(5);

        $this->student->refresh();
        $xpBefore = $this->student->xp;
        expect($xpBefore)->toBeGreaterThan(0);

        // Run the artisan command
        $this->artisan('repeats:freeze-eligible')->assertExitCode(0);

        $repeat->refresh();
        $this->student->refresh();

        expect($repeat->status)->toBe('FROZEN');
        expect($repeat->repeats)->toBe(0);
        expect($repeat->saved_reps)->toBe(5);
        expect($this->student->xp)->toEqual(0);
    });

    it('does not freeze repeats within threshold', function () {
        $response = $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $this->surah->name,
                'repeats' => 5,
                'last_repeat' => now()->subDays(10),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);
        $response->assertSuccessful();

        $repeat = Repeat::where('student_id', $this->student->id)->first();
        $this->artisan('repeats:freeze-eligible')->assertExitCode(0);

        $repeat->refresh();
        expect($repeat->status)->toBe('ACTIVE');
        expect($repeat->repeats)->toBe(5);
    });

    it('uses correct threshold based on repeat count', function () {
        // 15 repeats → threshold is 60 days
        $response = $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $this->surah->name,
                'repeats' => 15,
                'last_repeat' => now()->subDays(50),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);
        $response->assertSuccessful();

        $repeat = Repeat::where('student_id', $this->student->id)->first();

        // 50 days < 60 threshold → should NOT freeze
        $this->artisan('repeats:freeze-eligible')->assertExitCode(0);
        $repeat->refresh();
        expect($repeat->status)->toBe('ACTIVE');

        // Move last_repeat further back to exceed threshold
        $repeat->last_repeat = now()->subDays(65);
        $repeat->save(['edit' => true]);

        $this->artisan('repeats:freeze-eligible')->assertExitCode(0);
        $repeat->refresh();
        expect($repeat->status)->toBe('FROZEN');
    });

    it('dry-run mode does not freeze anything', function () {
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $this->surah->name,
                'repeats' => 5,
                'last_repeat' => now()->subDays(25),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $repeat = Repeat::where('student_id', $this->student->id)->first();

        $this->artisan('repeats:freeze-eligible --dry-run')->assertExitCode(0);

        $repeat->refresh();
        expect($repeat->status)->toBe('ACTIVE');
        expect($repeat->repeats)->toBe(5);
    });

    it('handles multiple students in a single run', function () {
        $studentB = Student::factory()->create([
            'name' => 'Student B',
            'group' => 'Test Group',
            'coins' => 0,
            'xp' => 0,
            'idle' => false,
        ]);

        $surah2 = QuranSurah::find(2);

        // Student A repeat
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $this->surah->name,
                'repeats' => 5,
                'last_repeat' => now()->subDays(25),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        // Student B repeat
        $this->post(route('repeat-record.store', ['student' => $studentB]), [
            [
                'id' => -1,
                'name' => $surah2->name,
                'repeats' => 3,
                'last_repeat' => now()->subDays(30),
                'mark' => 8,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $this->artisan('repeats:freeze-eligible')->assertExitCode(0);

        $repeatA = Repeat::where('student_id', $this->student->id)->first();
        $repeatB = Repeat::where('student_id', $studentB->id)->first();

        expect($repeatA->status)->toBe('FROZEN');
        expect($repeatB->status)->toBe('FROZEN');

        $this->student->refresh();
        $studentB->refresh();

        expect($this->student->xp)->toEqual(0);
        expect($studentB->xp)->toEqual(0);
    });
});

// =====================================================================
// repeatCards triggers freeze and shows gray
// =====================================================================

describe('repeatCards triggers freeze and shows gray', function () {
    it('repeatCards returns gray count for freeze-eligible repeats', function () {
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $this->surah->name,
                'repeats' => 5,
                'last_repeat' => now()->subDays(25),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $cards = $this->student->repeatCards();

        expect($cards['gray'])->toBe(1);
        expect($cards['error'])->toBe(0);

        // Verify the repeat was actually frozen
        $repeat = Repeat::where('student_id', $this->student->id)->first();
        expect($repeat->status)->toBe('FROZEN');
    });

    it('repeatCards does not re-freeze already frozen repeats', function () {
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $this->surah->name,
                'repeats' => 5,
                'last_repeat' => now()->subDays(25),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        // First call freezes
        $this->student->repeatCards();

        $recordCountAfterFreeze = Record::where('student_id', $this->student->id)->count();

        // Second call should not create new records
        $this->student->repeatCards();

        $recordCountAfterSecondCall = Record::where('student_id', $this->student->id)->count();
        expect($recordCountAfterSecondCall)->toBe($recordCountAfterFreeze);
    });
});

// =====================================================================
// RepeatController excludes frozen repeats
// =====================================================================

describe('RepeatController excludes frozen repeats from totals', function () {
    it('index totals exclude frozen repeat records', function () {
        $surah2 = QuranSurah::find(2);

        // Create active repeat
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $this->surah->name,
                'repeats' => 10,
                'last_repeat' => now(),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        // Create repeat that will be frozen
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $surah2->name,
                'repeats' => 5,
                'last_repeat' => now()->subDays(25),
                'mark' => 8,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        // Freeze the second repeat
        $frozenRepeat = Repeat::where('student_id', $this->student->id)
            ->where('name', $surah2->name)
            ->first();
        $frozenRepeat->autoFreezeIfEligible();

        // Call the repeats index endpoint
        $response = $this->get('/api/repeats?group=Test Group');
        $response->assertSuccessful();

        $data = $response->json();
        $studentData = collect($data)->firstWhere('id', $this->student->id);

        // The 'repeats' field should only include pages from the active repeat (total > 7)
        $activePages = $this->surahPages * 10;
        expect((int) $studentData['repeats'])->toBe((int) $activePages);
    });

    it('repeat_cards in index shows gray for frozen repeats', function () {
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $this->surah->name,
                'repeats' => 5,
                'last_repeat' => now()->subDays(25),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $response = $this->get('/api/repeats?group=Test Group');
        $response->assertSuccessful();

        $data = $response->json();
        $studentData = collect($data)->firstWhere('id', $this->student->id);

        expect($studentData['repeat_cards']['gray'])->toBe(1);
    });
});

// =====================================================================
// Freeze XP deduction affects rankings
// =====================================================================

describe('Freeze XP deduction affects rankings', function () {
    it('freeze causes student to drop in rank', function () {
        $studentB = Student::factory()->create([
            'name' => 'Student B',
            'group' => 'Test Group',
            'coins' => 0,
            'xp' => 0,
            'idle' => false,
        ]);

        $surah2 = QuranSurah::find(2);
        $surah2Pages = QuranSurah::getSurahPages($surah2->name);

        // Student A: repeat with many pages, old date (eligible for freeze)
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $this->surah->name,
                'repeats' => 5,
                'last_repeat' => now()->subDays(25),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        // Student B: repeat with recent activity (won't freeze)
        $this->post(route('repeat-record.store', ['student' => $studentB]), [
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
        $studentB->refresh();

        $studentAXp = $this->student->xp;
        $studentBXp = $studentB->xp;

        // Student A should have more XP (5 reps of surah1 vs 3 reps of surah2)
        expect($studentAXp)->toBeGreaterThan($studentBXp);

        // Now freeze Student A's repeat
        $repeat = Repeat::where('student_id', $this->student->id)->first();
        $repeat->autoFreezeIfEligible();

        $this->student->refresh();
        $studentB->refresh();

        // Student A XP should be 0 (all repeat XP deducted)
        expect($this->student->xp)->toEqual(0);

        // Recalculate all rankings to ensure consistency
        // (In production, the scheduled command does this; here we do it explicitly)
        app(StudentRankingService::class)->recalculateAll(false);

        $this->student->refresh();
        $studentB->refresh();

        // Student B should now have better (lower) rank
        expect($studentB->system_wide_rank)->toBeLessThan($this->student->system_wide_rank);
    });

    it('freeze and revival restores XP and rank', function () {
        // Create repeat eligible for freeze
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $this->surah->name,
                'repeats' => 5,
                'last_repeat' => now()->subDays(25),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $this->student->refresh();
        $xpBeforeFreeze = $this->student->xp;
        expect($xpBeforeFreeze)->toBeGreaterThan(0);

        // Freeze
        $repeat = Repeat::where('student_id', $this->student->id)->first();
        $repeat->autoFreezeIfEligible();

        $this->student->refresh();
        expect($this->student->xp)->toEqual(0);

        // Revive: post 3 accepted repeat records to trigger revival
        $repeat->refresh();
        expect($repeat->status)->toBe('FROZEN');

        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => $repeat->id,
                'name' => $this->surah->name,
                'repeats' => 3,
                'last_repeat' => now(),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $repeat->refresh();
        $this->student->refresh();

        // Revival should restore status and XP
        expect($repeat->status)->toBe('ACTIVE');
        expect($repeat->repeats)->toBe(8); // saved_reps(5) + revival(3)
        expect($this->student->xp)->toBeGreaterThan(0);
    });

    it('multiple freezes across students recalculate all rankings correctly', function () {
        $studentB = Student::factory()->create([
            'name' => 'Student B',
            'group' => 'Test Group',
            'coins' => 0,
            'xp' => 0,
            'idle' => false,
        ]);

        $studentC = Student::factory()->create([
            'name' => 'Student C',
            'group' => 'Test Group',
            'coins' => 0,
            'xp' => 0,
            'idle' => false,
        ]);

        $surah2 = QuranSurah::find(2);
        $surah3 = QuranSurah::find(3);

        // Student A: will be frozen
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $this->surah->name,
                'repeats' => 10,
                'last_repeat' => now()->subDays(25),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        // Student B: active, moderate XP
        $this->post(route('repeat-record.store', ['student' => $studentB]), [
            [
                'id' => -1,
                'name' => $surah2->name,
                'repeats' => 5,
                'last_repeat' => now(),
                'mark' => 8,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        // Student C: active, low XP
        $this->post(route('repeat-record.store', ['student' => $studentC]), [
            [
                'id' => -1,
                'name' => $surah3->name,
                'repeats' => 2,
                'last_repeat' => now(),
                'mark' => 7,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        // Run freeze command
        $this->artisan('repeats:freeze-eligible')->assertExitCode(0);

        $this->student->refresh();
        $studentB->refresh();
        $studentC->refresh();

        // Student A frozen → XP = 0
        expect($this->student->xp)->toEqual(0);

        // Student B should be rank 1 (highest XP among active)
        expect($studentB->system_wide_rank)->toBe(1);

        // Student C should be rank 2
        expect($studentC->system_wide_rank)->toBe(2);
    });
});

// =====================================================================
// Edge cases
// =====================================================================

describe('Edge cases', function () {
    it('recently recited repeat is not frozen', function () {
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $this->surah->name,
                'repeats' => 5,
                'last_repeat' => now()->subDays(5),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $repeat = Repeat::where('student_id', $this->student->id)->first();
        $result = $repeat->autoFreezeIfEligible();

        expect($result)->toBeFalse();
        expect($repeat->status)->toBe('ACTIVE');
        expect($repeat->repeats)->toBe(5);
    });

    it('already-frozen repeat is skipped without creating duplicate records', function () {
        $this->post(route('repeat-record.store', ['student' => $this->student]), [
            [
                'id' => -1,
                'name' => $this->surah->name,
                'repeats' => 5,
                'last_repeat' => now()->subDays(25),
                'mark' => 9,
                'method' => 'l',
                'status' => 'accepted',
            ],
        ]);

        $repeat = Repeat::where('student_id', $this->student->id)->first();

        // First freeze
        $result1 = $repeat->autoFreezeIfEligible();
        expect($result1)->toBeTrue();

        $recordCount = Record::where('student_id', $this->student->id)->count();

        // Second call should be a no-op
        $repeat->refresh();
        $result2 = $repeat->autoFreezeIfEligible();
        expect($result2)->toBeFalse();

        $recordCountAfter = Record::where('student_id', $this->student->id)->count();
        expect($recordCountAfter)->toBe($recordCount);
    });
});
