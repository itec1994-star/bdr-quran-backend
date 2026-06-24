<?php

namespace App\Services\ColorCalcTypes;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

class NormalColorCalc
{
    public function currentColor($repeat, $largeRepeatFactor)
    {
        if (($repeat->status ?? 'ACTIVE') === 'FROZEN') {
            return 'gray';
        }

        $now = Carbon::now();

        $tooOldDate = Carbon::parse('2022-01-01');

        $lastRepeatValue = $repeat->last_repeat;
        if (empty($lastRepeatValue)) {
            return 'gray';
        }

        try {
            $lastRepeat = Carbon::parse($lastRepeatValue);
        } catch (Throwable $error) {
            return 'gray';
        }

        if ($lastRepeat->lessThanOrEqualTo($tooOldDate)) {
            Log::info('[COLOR] Gray - too old', [
                'surah' => $repeat->name,
                'last_repeat' => $lastRepeat,
            ]);

            return 'gray';
        }

        $diff = $now->diffInDays($lastRepeat, true);

        $repeatCountFactor = $repeat->repeats >= 25 ? 2 : 1;

        $medium = 7 * $largeRepeatFactor * $repeatCountFactor;
        $long = 14 * $largeRepeatFactor * $repeatCountFactor;

        if ($repeat->repeats < 10) {
            $medium = 3;
            $long = 7;
        }

        $color = $diff < $medium ? 'success' : ($diff < $long ? 'warning' : 'error');

        Log::info('[COLOR] Calculated', [
            'surah' => $repeat->name,
            'repeats' => $repeat->repeats,
            'last_repeat' => $lastRepeat,
            'now' => $now->toDateString(),
            'diff_days' => $diff,
            'largeRepeatFactor' => $largeRepeatFactor,
            'repeatCountFactor' => $repeatCountFactor,
            'medium_threshold' => $medium,
            'long_threshold' => $long,
            'color' => $color,
        ]);

        return $color;
    }

    public function remainingDaysBeforeColorChange($repeat, $largeRepeatFactor = 1)
    {
        if (($repeat->status ?? 'ACTIVE') === 'FROZEN') {
            return -1;
        }

        $now = Carbon::now();

        $tooOldDate = Carbon::parse('2022-01-01');

        $lastRepeatValue = $repeat->last_repeat;
        if (empty($lastRepeatValue)) {
            return -1;
        }

        try {
            $lastRepeat = Carbon::parse($lastRepeatValue);
        } catch (Throwable $error) {
            return -1;
        }

        if ($lastRepeat->lessThanOrEqualTo($tooOldDate)) {
            return -1;
        }

        $diff = $now->diffInDays($lastRepeat, true);

        $repeatCountFactor = $repeat->repeats >= 25 ? 2 : 1;

        $medium = 7 * $largeRepeatFactor * $repeatCountFactor;
        $long = 14 * $largeRepeatFactor * $repeatCountFactor;

        if ($repeat->repeats < 10) {
            $medium = 3;
            $long = 7;
        }

        return in_array($medium - $diff, range(1, 4)) ? $medium - $diff : (in_array($long - $diff, range(1, 4)) ? $long - $diff : -1);
    }
}
