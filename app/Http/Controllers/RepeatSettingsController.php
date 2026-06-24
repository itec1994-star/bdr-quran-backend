<?php

namespace App\Http\Controllers;

use App\Models\RepeatRewardSetting;
use Illuminate\Http\Request;

class RepeatSettingsController extends Controller
{
    public function show()
    {
        return response()->json(RepeatRewardSetting::current());
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'threshold_repeats' => ['required', 'integer', 'min:0'],
            'period_days' => ['required', 'integer', 'min:0'],
            'restricted_coins_per_repeat' => ['required', 'integer'],
            'restricted_xp_per_repeat' => ['required', 'integer'],
        ]);

        $settings = RepeatRewardSetting::current();
        $settings->fill($data);
        $settings->save();

        return response()->json($settings);
    }
}
