<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class RepeatRecordFactory extends Factory
{
    public function definition()
    {
        return [
            'mark' => $this->faker->numberBetween(5, 10),
            'notes' => $this->faker->text(20),
        ];
    }
}
