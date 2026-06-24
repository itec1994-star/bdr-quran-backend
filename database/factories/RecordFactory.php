<?php

namespace Database\Factories;

namespace Database\Factories;

use App\Models\Record;
use Illuminate\Database\Eloquent\Factories\Factory;

class RecordFactory extends Factory
{
    public function definition()
    {
        return [
            'student_id' => 1,
            'points' => $this->faker->numberBetween(-5, 25),
            'category' => $this->faker->randomElement(Record::categories()),
            'date' => $this->faker->dateTimeBetween('-30 days'),
        ];
    }
}
