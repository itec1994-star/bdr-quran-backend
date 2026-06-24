<?php

namespace App\Services\ColorCalcTypes;

use Carbon\Carbon;
use Throwable;

class WithBlackColorCalc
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
            return 'gray';
        }

        $diff = $now->diffInDays($lastRepeat, true);

        $repeatCountFactor = $repeat->repeats >= 25 ? 2 : 1;

        $medium = 7 * $largeRepeatFactor * $repeatCountFactor;
        $long = 14 * $largeRepeatFactor * $repeatCountFactor;

        $tooLongFactor = $repeat->repeats >= 15 ? 28 : 14;
        $tooLong = $tooLongFactor + $long;

        // check if repeat is too old (before 2021-06-02)
        return $diff < $medium ? 'success' : ($diff < $long ? 'warning' : ($diff < $tooLong ? 'error' : 'black'));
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

        $tooLongFactor = $repeat->repeats >= 15 ? 28 : 14;
        $tooLong = $tooLongFactor + $long;

        return in_array($medium - $diff, range(1, 4)) ? $medium - $diff : (in_array($long - $diff, range(1, 4)) ? $long - $diff : (in_array($tooLong - $diff, range(1, 4)) ? $tooLong - $diff : -1));
    }
}
