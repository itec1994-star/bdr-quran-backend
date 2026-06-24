<?php

namespace Database\Factories;

use App\Models\QuranSurah;
use Illuminate\Database\Eloquent\Factories\Factory;

class RepeatFactory extends Factory
{
    public function definition()
    {
        return [
            'name' => $this->faker->randomElement(QuranSurah::all()->pluck('name')->toArray()),
            'repeats' => $this->faker->numberBetween(1, 10),
            'last_repeat' => $this->faker->dateTimeBetween('-30 days'),
        ];
    }
}
