<?php

namespace Database\Factories;

namespace Database\Factories;

use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudentFactory extends Factory
{
    public function definition()
    {
        return [
            'name' => $this->faker->name,
            'group' => Group::factory(),
            'secret_code' => $this->faker->numerify('######'),
            'sort_num' => $this->faker->numberBetween(1, 25),
        ];
    }
}
