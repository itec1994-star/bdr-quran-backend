<?php

namespace App\Http\Controllers;

use App\Models\LeagueMatch;
use Illuminate\Http\Request;

class LeagueMatchController extends Controller
{
    public function update(LeagueMatch $leagueMatch, Request $request)
    {
        $validated = $request->validate([
            'first_id' => 'nullable|exists:students,id',
            'first_hifz_goal' => 'nullable|numeric',
            'first_repeat_goal' => 'nullable|numeric',
            'second_id' => 'nullable|exists:students,id',
            'second_hifz_goal' => 'nullable|numeric',
            'second_repeat_goal' => 'nullable|numeric',
        ]);

        return $leagueMatch->update($validated);
    }

    public function destroy(LeagueMatch $leagueMatch)
    {
        return $leagueMatch->delete();
    }
}
