<?php

namespace Database\Factories;

use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;

class TeamFactory extends Factory
{
    public function definition()
    {
        return [
            'name' => $this->faker->word,
            'group_id' => Group::factory(),
        ];
    }
}
