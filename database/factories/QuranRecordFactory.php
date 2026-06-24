<?php

namespace Database\Factories;

use App\Models\QuranSurah;
use Illuminate\Database\Eloquent\Factories\Factory;

class QuranRecordFactory extends Factory
{
    public function definition()
    {
        $newPages = $this->faker->numberBetween(0, 10);
        $oldPages = $this->faker->numberBetween(0, 10);
        $rabtPages = $this->faker->numberBetween(0, 10);

        return [
            'new_pages' => $newPages,
            'old_pages' => $oldPages,
            'rabt_pages' => $rabtPages,
            'points' => $newPages * 10 + $oldPages * 5 + $rabtPages * 2,
            'name' => $this->faker->randomElement(QuranSurah::all()->pluck('name')->toArray()),
        ];
    }
}
