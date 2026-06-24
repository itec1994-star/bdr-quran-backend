<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Student;

class BotController extends Controller
{
    public function all($group, $column, $day = null)
    {
        $groupIn = Group::where('name', $group)->first();

        if ($column == 'total') {
            return $this->total($groupIn);
        } elseif ($column == 'no_program') {
            return $this->noProgram($groupIn, $day);
        } else {
            return $this->ramadan($groupIn, $column, $day);
        }
    }

    public function total($group)
    {
        $message = '🌟🌟  Ramadan places in yesterday program in ' . $group->name . " group 🌟🌟 \n";
        $new_orders = Student::all()->where('idle', false)->where('group', $group->name)->sortByDesc(fn ($std) => $std->yesterdayMark())->values();

        for ($i = 1; $i <= count($new_orders); $i++) {
            $new_orders[$i - 1]->place = $i;
            $message = $message . $i . '- ';

            if ($new_orders[$i - 1]->place == 1) {
                $message .= '🥇 ';
            } elseif ($new_orders[$i - 1]->place == 2) {
                $message .= '🥈 ';
            } elseif ($new_orders[$i - 1]->place == 3) {
                $message .= '🥉 ';
            }
            $message = $message . $new_orders[$i - 1]->name . ': ' . $new_orders[$i - 1]->yesterdayMark() . '%' . "\n";
        }

        return nl2br($message);
    }

    public function ramadan($group, $column, $day = null)
    {

        $message = '🌟🌟 ' . $column . ' Places in ' . $group->name . " group 🌟🌟 \n";

        $new_orders = Student::all()->where('idle', false)->where('group', $group->name)->sortByDesc(fn ($std) => $std->ramadanData($day)[$column])->values();

        for ($i = 1; $i <= count($new_orders); $i++) {
            $new_orders[$i - 1]->place = $i;
            $message = $message . $i . '- ';
            if ($new_orders[$i - 1]->place == 1) {
                $message .= '🥇 ';
            } elseif ($new_orders[$i - 1]->place == 2) {
                $message .= '🥈 ';
            } elseif ($new_orders[$i - 1]->place == 3) {
                $message .= '🥉 ';
            }
            $message = $message . $new_orders[$i - 1]->name . ': ' . ceil($new_orders[$i - 1]->ramadanData($day)[$column]) . "\n";
        }

        return nl2br($message);
    }

    public function noProgram($group, $day)
    {
        $message = '🌟🌟 Students that did not added yesterday program yet in ' . $group->name . " group 🌟🌟 \n";

        $students = Student::where('idle', false)->where('group', $group->name)->get();
        foreach ($students as $std) {

            if ($day == 'today') {
                if (! $std->fillTodayProgram()) {
                    $message = $message . $std->name . "\n";
                }
            } elseif ($day == 'yesterday') {
                if (! $std->fillYesterdayProgram()) {
                    $message = $message . $std->name . "\n";
                }
            }

        }

        return nl2br($message);
    }
}
