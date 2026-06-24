<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class LeagueRound extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function matches()
    {
        if ($this->status == 'scheduled') {
            $students = Student::query()->where('idle', false)->where('group', $this->group)->get();
            $this->resetResults();
            $matches = $this->leagueMatches()->get();
            foreach ($matches as &$match) {
                $match['first_name'] = $students->firstWhere('id', $match->first_id)['name'];
                if ($match->second_id != null) {
                    $match['second_name'] = $students->firstWhere('id', $match->second_id)['name'];
                }
            }

            return $matches;
        }

        $students = Student::query()->where('idle', false)->where('group', $this->group)->get();
        $studentsIds = $students->pluck('id')->flatten();
        $quranResults = QuranRecord::query()
            ->whereIn('student_id', $studentsIds)
            ->whereBetween('date', [$this->start_date, $this->end_date])
            ->where('status', 'accepted')
            ->groupBy('student_id')
            ->selectRaw(DB::raw('sum(new_pages) as new_pages, student_id'))
            ->get();
        $repeatResults = RepeatRecord::query()
            ->join('repeats', 'repeats.id', '=', 'repeat_records.repeat_id')
            ->join('quran_surahs', 'quran_surahs.name', '=', 'repeats.name')
            ->whereIn('repeats.student_id', $studentsIds)
            ->whereBetween('date', [$this->start_date, $this->end_date])
            // ? ->where('total', '>', 7)
            ->where('status', 'accepted')
            ->groupBy('repeats.student_id')
            ->selectRaw(DB::raw('sum(pages * repeat_records.repeats) as total_pages, repeats.student_id'))
            ->get();
        $matches = $this->leagueMatches()->get();

        foreach ($matches as &$match) {
            $match->first_hifz_result = $quranResults->firstWhere('student_id', $match->first_id)['new_pages'] ?? 0;
            $match->first_repeat_result = $repeatResults->firstWhere('student_id', $match->first_id)['total_pages'] ?? 0;

            $firstHifzResultPercentage = $match->first_hifz_goal ? $match->first_hifz_result / $match->first_hifz_goal : 0;
            $firstRepeatResultPercentage = $match->first_repeat_goal ? $match->first_repeat_result / $match->first_repeat_goal : 0;
            $match->first_result_percentage = ($firstHifzResultPercentage + $firstRepeatResultPercentage) / 2;

            if ($match->second_id != null) {
                $match->second_hifz_result = $quranResults->firstWhere('student_id', $match->second_id)['new_pages'] ?? 0;
                $match->second_repeat_result = $repeatResults->firstWhere('student_id', $match->second_id)['total_pages'] ?? 0;

                $secondHifzResultPercentage = $match->second_hifz_goal ? $match->second_hifz_result / $match->second_hifz_goal : 0;
                $secondRepeatResultPercentage = $match->second_repeat_goal ? $match->second_repeat_result / $match->second_repeat_goal : 0;
                $match->second_result_percentage = ($secondHifzResultPercentage + $secondRepeatResultPercentage) / 2;

                $match->first_points = $this->calculatePlayerPoints($firstHifzResultPercentage, $firstRepeatResultPercentage);
                $match->second_points = $this->calculatePlayerPoints($secondHifzResultPercentage, $secondRepeatResultPercentage);

                $match->first_points += ($match->first_points >= 3 && $match->first_points > $match->second_points)
                    || ($match->first_points >= 3 && $match->first_points == $match->second_points && $match->first_result_percentage > $match->second_result_percentage);
                $match->second_points += ($match->seconds_points >= 3 && $match->seconds_points > $match->first_points)
                    || ($match->second_points >= 3 && $match->seconds_points == $match->first_points && $match->second_result_percentage > $match->first_result_percentage);
            } else {
                $match->first_points = $this->calculatePlayerPoints($firstHifzResultPercentage, $firstRepeatResultPercentage);
            }

            $match->save();

            $match['first_name'] = $students->firstWhere('id', $match->first_id)['name'];
            if ($match->second_id != null) {
                $match['second_name'] = $students->firstWhere('id', $match->second_id)['name'];
            }
        }

        return $matches;
    }

    public function leagueMatches()
    {
        return $this->hasMany(LeagueMatch::class);
    }

    private function calculatePlayerPoints($hifzPercentage, $repeatPercentage): int
    {
        $points = 0;
        if ($hifzPercentage >= 1.0) {
            $points++;
        }
        if ($repeatPercentage >= 1.0) {
            $points++;
        }
        if ($hifzPercentage >= 1.0 && $repeatPercentage >= 1.0) {
            $points++;
        }
        // 1 extra point for each 100%
        if ($hifzPercentage >= 1.0 && $repeatPercentage >= 1.0) {
            $points += (int) $hifzPercentage - 1;
            $points += (int) $repeatPercentage - 1;
        }

        return $points;
    }

    private function resetResults()
    {
        $this->leagueMatches()->update([
            'first_hifz_result' => null,
            'first_repeat_result' => null,
            'first_result_percentage' => null,
            'first_points' => null,
            'second_hifz_result' => null,
            'second_repeat_result' => null,
            'second_result_percentage' => null,
            'second_points' => null,
        ]);
    }
}
