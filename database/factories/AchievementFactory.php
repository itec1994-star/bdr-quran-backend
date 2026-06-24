<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AchievementFactory extends Factory
{
    public function definition()
    {
        return [
            'name' => $this->faker->name(),
            'description' => $this->faker->text(30),
            'type' => $this->faker->randomElement(['bronze', 'silver', 'gold', 'platinum']),
        ];
    }
}
