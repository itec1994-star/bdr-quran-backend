<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class QuranSurahFactory extends Factory
{
    public function definition()
    {
        return [
            'name' => $this->faker->name,
            'pages' => $this->faker->numberBetween(0, 20),
        ];
    }
}
