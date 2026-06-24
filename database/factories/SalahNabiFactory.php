<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SalahNabiFactory extends Factory
{
    public function definition()
    {
        return [
            'date' => $this->faker->dateTimeBetween('-30 days'),
            'quantity' => $this->faker->numberBetween(1000, 10000),
        ];
    }
}
