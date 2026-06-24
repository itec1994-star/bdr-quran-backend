<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RepeatRewardSetting extends Model
{
    use HasFactory;

    protected $guarded = [];

    public static function current(): self
    {
        $settings = static::query()->first();

        if ($settings) {
            return $settings;
        }

        return static::query()->create([
            'threshold_repeats' => 50,
            'period_days' => 7,
            'restricted_coins_per_repeat' => 1,
            'restricted_xp_per_repeat' => 1,
        ]);
    }
}
