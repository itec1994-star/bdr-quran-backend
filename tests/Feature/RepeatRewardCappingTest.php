<?php

use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\QuranSurah;
use App\Models\Record;
use App\Models\Repeat;
use App\Models\RepeatRecord;
use App\Models\RepeatRewardSetting;
use App\Models\Student;
use App\Services\RepeatRecordService;
use Database\Seeders\QuranSurahSeeder;

beforeEach(function () {
    $this->seed(QuranSurahSeeder::class);

    $this->surah = QuranSurah::find(1);
    $this->surahPages = QuranSurah::getSurahPages($this->surah->name);

    $this->group = Group::factory()->create(['name' => 'Test Group']);

    $this->student = Student::factory()->create([
        'name' => 'Test Student',
        'group' => 'Test Group',
        'coins' => 0,
        'xp' => 0,
        'idle' => false,
    ]);

    $this->teacher = Student::factory()->create(['group' => 'Test Group']);
    GroupTeacherRole::create([
        'group_id' => $this->group->id,
        'student_id' => $this->teacher->id,
        'role' => 'assistant_teacher',
    ]);

    // Set up capping: threshold=5, period=7 days, restricted=1 coin/xp per repeat
    RepeatRewardSetting::query()->delete();
    RepeatRewardSetting::create([
        'threshold_repeats' => 5,
        'period_days' => 7,
        'restricted_coins_per_repeat' => 1,
        'restricted_xp_per_repeat' => 1,
    ]);

    $this->actingAs($this->teacher, 'student');
});

it('awards full rewards for repeats below threshold', function () {
    $coinsFactor = config('reward.coins.repeat');
    $xpFactor = config('reward.xp.repeat');

    $response = $this->post(route('repeat-record.store', ['student' => $this->student]), [
        [
            'id' => -1,
            'name' => $this->surah->name,
            'repeats' => 3,
            'last_repeat' => now(),
            'mark' => 9,
            'method' => 'l',
            'status' => 'accepted',
        ],
    ]);

    $response->assertSuccessful();

    $expectedCoins = $coinsFactor * 3 * $this->surahPages;
    $expectedXp = $xpFactor * 3 * $this->surahPages;

    $record = Record::where('student_id', $this->student->id)
        ->where('category', 'quran')
        ->first();

    expect($record->points)->toBe((int) $expectedCoins);
    expect($record->xp_points)->toEqual((int) $expectedXp);
});

it('caps rewards for repeats exceeding threshold in single batch', function () {
    $coinsFactor = config('reward.coins.repeat');
    $xpFactor = config('reward.xp.repeat');

    // 8 repeats in one go — 5 full + 3 restricted
    $response = $this->post(route('repeat-record.store', ['student' => $this->student]), [
        [
            'id' => -1,
            'name' => $this->surah->name,
            'repeats' => 8,
            'last_repeat' => now(),
            'mark' => 9,
            'method' => 'l',
            'status' => 'accepted',
        ],
    ]);

    $response->assertSuccessful();

    $fullCoins = (int) ($coinsFactor * 5 * $this->surahPages);
    $restrictedCoins = 1 * 3;
    $expectedCoins = $fullCoins + $restrictedCoins;

    $record = Record::where('student_id', $this->student->id)
        ->where('category', 'quran')
        ->first();

    expect($record->points)->toBe($expectedCoins);
    expect($record->xp_points)->toEqual($expectedCoins); // same since both factors are 1
});

it('deleting a mixed full+restricted batch reverses the exact awarded amount', function () {
    $coinsFactor = config('reward.coins.repeat');

    // Add 8 repeats: 5 at full rate + 3 at restricted rate
    $response = $this->post(route('repeat-record.store', ['student' => $this->student]), [
        [
            'id' => -1,
            'name' => $this->surah->name,
            'repeats' => 8,
            'last_repeat' => now(),
            'mark' => 9,
            'method' => 'l',
            'status' => 'accepted',
        ],
    ]);
    $response->assertSuccessful();

    $this->student->refresh();
    $fullCoins = (int) ($coinsFactor * 5 * $this->surahPages);
    $restrictedCoins = 3; // 3 * 1
    $expectedCoins = $fullCoins + $restrictedCoins;
    expect($this->student->coins)->toBe($expectedCoins);

    // Delete the repeat record
    $repeatRecord = RepeatRecord::where('student_id', $this->student->id)
        ->first();

    $repeatRecordService = app(RepeatRecordService::class);
    $repeatRecordService->delete($repeatRecord);

    $this->student->refresh();

    // BUG: Without fix, deletion uses full rate for all 8 repeats (8 * pages * factor = 80)
    // instead of reversing the actual 53 coins. This makes coins go negative.
    // After fix: deletion should reverse exactly 53, restoring student to 0.
    expect($this->student->coins)->toBe(0);
    expect($this->student->xp)->toEqual(0);
});

it('deleting fully-restricted repeats reverses only the restricted amount', function () {
    $coinsFactor = config('reward.coins.repeat');

    // Add 8 repeats in one go: 5 full + 3 restricted. This sets limit_started_at.
    $response = $this->post(route('repeat-record.store', ['student' => $this->student]), [
        [
            'id' => -1,
            'name' => $this->surah->name,
            'repeats' => 8,
            'last_repeat' => now(),
            'mark' => 9,
            'method' => 'l',
            'status' => 'accepted',
        ],
    ]);
    $response->assertSuccessful();

    $this->student->refresh();
    $coinsAfterFirst = $this->student->coins;

    // Add 4 more repeats — all should be restricted (within the 7-day period)
    $repeat = Repeat::where('student_id', $this->student->id)
        ->where('name', $this->surah->name)
        ->first();

    $response2 = $this->post(route('repeat-record.store', ['student' => $this->student]), [
        [
            'id' => $repeat->id,
            'name' => $this->surah->name,
            'repeats' => 4,
            'last_repeat' => now(),
            'mark' => 9,
            'method' => 'l',
            'status' => 'accepted',
        ],
    ]);
    $response2->assertSuccessful();

    $this->student->refresh();
    // The second batch should add 4 * 1 = 4 restricted coins
    expect($this->student->coins)->toBe($coinsAfterFirst + 4);

    // Now delete the second batch
    $repeatRecord = RepeatRecord::where('repeat_id', $repeat->id)
        ->orderBy('id', 'desc')
        ->first();

    $repeatRecordService = app(RepeatRecordService::class);
    $repeatRecordService->delete($repeatRecord);

    $this->student->refresh();

    // BUG: Without fix, deletion removes 4 * pages * factor (= 40) instead of 4
    // After fix: should restore to coins before second batch
    expect($this->student->coins)->toBe($coinsAfterFirst);
});

it('deleting full-rate repeats below threshold reverses correctly', function () {
    $coinsFactor = config('reward.coins.repeat');
    $xpFactor = config('reward.xp.repeat');

    // Add 3 repeats — all below threshold, full rate
    $response = $this->post(route('repeat-record.store', ['student' => $this->student]), [
        [
            'id' => -1,
            'name' => $this->surah->name,
            'repeats' => 3,
            'last_repeat' => now(),
            'mark' => 9,
            'method' => 'l',
            'status' => 'accepted',
        ],
    ]);
    $response->assertSuccessful();

    $this->student->refresh();
    $expectedCoins = (int) ($coinsFactor * 3 * $this->surahPages);
    expect($this->student->coins)->toBe($expectedCoins);

    // Delete the repeat record
    $repeatRecord = RepeatRecord::where('student_id', $this->student->id)->first();
    $repeatRecordService = app(RepeatRecordService::class);
    $repeatRecordService->delete($repeatRecord);

    $this->student->refresh();

    // Full rate deletion should work correctly (this case was already fine)
    expect($this->student->coins)->toBe(0);
    expect($this->student->xp)->toEqual(0);
});
