<?php

namespace App\Services;

use App\Services\ColorCalcTypes\NormalColorCalc;
use App\Services\ColorCalcTypes\WithBlackColorCalc;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Throwable;

class ColorCalc
{
    public static function create()
    {
        $featureEnabledKey = config('app.name') . ':' . 'black_color_feature_enabled';
        $featureEnabled = null;
        try {
            $featureEnabled = Redis::get($featureEnabledKey);
        } catch (Throwable $error) {
            Log::warning('[COLOR] Redis unavailable, defaulting to normal color calc', [
                'error' => $error->getMessage(),
            ]);
        }

        return match ($featureEnabled) {
            'true' => new WithBlackColorCalc,
            'false' => new NormalColorCalc,
            default => new NormalColorCalc,
        };
    }
}
