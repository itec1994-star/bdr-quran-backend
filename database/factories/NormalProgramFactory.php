<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class NormalProgramFactory extends Factory
{
    public function definition()
    {
        return [
            'date' => $this->faker->dateTimeBetween('-30 days'),
            'faraed' => $this->faker->numberBetween(0, 5),
            'sunan' => $this->faker->randomElement([0, 2, 4, 6, 8, 10, 12, 14, 16, 18]),
            'tahajud' => $this->faker->randomElement([0, 0.25, 0.5, 0.75, 1.0, 1.5, 2.0]),
            'zikr_hours' => $this->faker->randomElement([0, 0.25, 0.5, 0.75, 1.0, 1.5, 2.0]),
            'duha' => $this->faker->boolean(),
            'awabeen' => $this->faker->boolean(),
            'witr' => $this->faker->boolean(),
            'qiam' => $this->faker->randomElement([0, 0.25, 0.5, 0.75, 1.0, 1.5, 2.0]),
            'mokoth' => $this->faker->randomElement([0, 0.5, 1.0]),
            'bakarah' => $this->faker->boolean(),
            'anaam' => $this->faker->boolean(),
            'siam' => $this->faker->boolean(),
            'awrad' => $this->faker->randomElement([0, 0.25, 0.5, 0.75, 1.0, 1.5, 2.0]),
            'hifz' => $this->faker->randomElement([0, 0.25, 0.5, 0.75, 1.0, 1.5, 2.0]),
            'zikr' => $this->faker->randomElement([0, 0.25, 0.5, 0.75, 1.0, 1.5, 2.0]),
            'mokoth_duha' => $this->faker->boolean(),
        ];
    }
}
