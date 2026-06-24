<?php

namespace App\Http\Controllers;

use App\Models\LeagueMatch;
use App\Models\LeagueRound;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeagueRoundController extends Controller
{
    public function index(Request $request)
    {
        $group = $request->group;
        $status = $request->status;

        return LeagueRound::query()
            ->when($group, function ($query) use ($group): void {
                $query->where('group', $group);
            })
            ->when($status, function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'group' => 'required|string|exists:groups,name',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'status' => 'nullable|in:scheduled,active,ended',
            'matches' => 'required|array',
            'matches.*.first_id' => 'required|exists:students,id',
            'matches.*.first_hifz_goal' => 'required|numeric',
            'matches.*.first_repeat_goal' => 'required|numeric',
            'matches.*.second_id' => 'nullable|exists:students,id',
            'matches.*.second_hifz_goal' => 'nullable|numeric',
            'matches.*.second_repeat_goal' => 'nullable|numeric',
        ]);

        if (LeagueRound::query()
            ->where('group', $validated['group'])
            ->where(function ($query) use ($validated): void {
                $query->where(function ($query) use ($validated): void {
                    $query->whereDate('start_date', '<=', $validated['start_date'])
                        ->whereDate('end_date', '>=', $validated['start_date']);
                })->orWhere(function ($query) use ($validated): void {
                    $query->whereDate('start_date', '<=', $validated['end_date'])
                        ->whereDate('end_date', '>=', $validated['end_date']);
                });
            })
            ->exists()
        ) {
            return response()->json(['message' => 'An overlap with an existing round was found for this group'], 400);
        }

        $round = DB::transaction(function () use ($validated) {
            $round = LeagueRound::query()->create([
                'name' => $validated['name'],
                'group' => $validated['group'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'status' => $validated['status'] ?? 'scheduled',
            ]);
            $round->leagueMatches()->createMany($validated['matches']);

            return $round;
        });

        return response()->json($round, 201);
    }

    public function show(LeagueRound $leagueRound)
    {
        $leagueRound['matches'] = $leagueRound->matches();

        return response()->json($leagueRound);
    }

    public function update(LeagueRound $leagueRound, Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'group' => 'required|string|exists:groups,name',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'status' => 'required|in:scheduled,active,ended',
            'matches' => 'nullable|array',
            'matches.*.first_id' => 'required|exists:students,id',
            'matches.*.first_hifz_goal' => 'required|numeric',
            'matches.*.first_repeat_goal' => 'required|numeric',
            'matches.*.second_id' => 'nullable|exists:students,id',
            'matches.*.second_hifz_goal' => 'nullable|numeric',
            'matches.*.second_repeat_goal' => 'nullable|numeric',
        ]);

        return DB::transaction(function () use (&$leagueRound, $validated) {
            if ($validated['matches'] ?? false) {
                $leagueRound->leagueMatches()->delete();
                $leagueRound->leagueMatches()->createMany($validated['matches']);
            }
            unset($validated['matches']);
            $leagueRound->update($validated);

            return $this->show($leagueRound);
        });
    }

    public function destroy(LeagueRound $leagueRound)
    {
        return $leagueRound->delete();
    }

    public function standing(Request $request)
    {
        $group = $request->group;
        $round = $request->round;

        $students = Student::query()->where('idle', false)
            ->when($group, function ($query, $group): void {
                $query->where('group', $group);
            })
            ->get();

        $firstPoints = LeagueMatch::query()
            ->whereIn('first_id', $students->pluck('id'))
            ->whereRelation('leagueRound', 'status', '!=', 'scheduled')
            ->selectRaw(
                'first_id as student_id, SUM(first_points) as points_sum, AVG(first_result_percentage) as percentage_avg, '
                . 'SUM(first_points >= 3) as goal_achieved, SUM(first_hifz_result >= first_hifz_goal) as hifz_goal_achieved, '
                . 'SUM(first_repeat_result >= first_repeat_goal) as repeat_goal_achieved, SUM(first_points >= 3 AND first_points > second_points) as win, '
                . 'SUM(first_points >= 3 AND first_points = second_points) as draw, SUM(first_points < 3 OR first_points < second_points) as lose, COUNT(*) as matches_count,'
                . 'SUM(first_hifz_result) as hifz_result, SUM(first_repeat_result) as repeat_result'
            )
            ->when($round, function ($query) use ($round): void {
                $query->where('league_round_id', $round);
            })
            ->groupBy('first_id')
            ->get();

        $secondPoints = LeagueMatch::query()
            ->whereIn('second_id', $students->pluck('id'))
            ->whereRelation('leagueRound', 'status', '!=', 'scheduled')
            ->selectRaw(
                'second_id as student_id, SUM(second_points) as points_sum, AVG(second_result_percentage) as percentage_avg, '
                . 'SUM(second_points >= 3) as goal_achieved, SUM(second_hifz_result >= second_hifz_goal) as hifz_goal_achieved, '
                . 'SUM(second_repeat_result >= second_repeat_goal) as repeat_goal_achieved, SUM(second_points >= 3 AND second_points > first_points) as win, '
                . 'SUM(second_points >= 3 AND second_points = first_points) as draw, SUM(second_points < 3 OR second_points < first_points) as lose, COUNT(*) as matches_count,'
                . 'SUM(second_hifz_result) as hifz_result, SUM(second_repeat_result) as repeat_result'
            )
            ->when($round, function ($query) use ($round): void {
                $query->where('league_round_id', $round);
            })
            ->groupBy('second_id')
            ->get();

        return response()->json($students->map(function ($student) use ($firstPoints, $secondPoints) {
            $result1 = $firstPoints->firstWhere('student_id', $student->id);
            $result2 = $secondPoints->firstWhere('student_id', $student->id);
            $student['result'] = [
                'points_sum' => ($result1['points_sum'] ?? 0) + ($result2['points_sum'] ?? 0),
                'percentage_avg' => ($result1['percentage_avg'] ?? 0) + ($result2['percentage_avg'] ?? 0),
                'goal_achieved' => ($result1['goal_achieved'] ?? 0) + ($result2['goal_achieved'] ?? 0),
                'hifz_goal_achieved' => ($result1['hifz_goal_achieved'] ?? 0) + ($result2['hifz_goal_achieved'] ?? 0),
                'repeat_goal_achieved' => ($result1['repeat_goal_achieved'] ?? 0) + ($result2['repeat_goal_achieved'] ?? 0),
                'win' => ($result1['win'] ?? 0) + ($result2['win'] ?? 0),
                'draw' => ($result1['draw'] ?? 0) + ($result2['draw'] ?? 0),
                'lose' => ($result1['lose'] ?? 0) + ($result2['lose'] ?? 0),
                'matches_count' => ($result1['matches_count'] ?? 0) + ($result2['matches_count'] ?? 0),
                'hifz_result' => ($result1['hifz_result'] ?? 0) + ($result2['hifz_result'] ?? 0),
                'repeat_result' => ($result1['repeat_result'] ?? 0) + ($result2['repeat_result'] ?? 0),
            ];

            return $student;
        })->sortBy([
            ['result.points', 'desc'],
            ['result.percentage', 'desc'],
        ]));
    }
}
