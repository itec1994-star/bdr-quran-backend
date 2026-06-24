<?php

namespace Database\Seeders;

use App\Models\Record;
use App\Models\Repeat;
use App\Models\Student;
use Illuminate\Database\Seeder;

class RepeatSeeder extends Seeder
{
    public function run()
    {
        $students = Student::all();
        foreach ($students as $std) {
            $repeats = Repeat::factory(rand(1, 5))->create([
                'student_id' => $std->id,
            ]);
            foreach ($repeats as $repeat) {
                Record::addByRepeat($repeat, $repeat->repeats);
            }
        }
    }
}
