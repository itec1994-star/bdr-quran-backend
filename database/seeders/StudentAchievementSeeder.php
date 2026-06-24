<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\Student;
use Illuminate\Database\Seeder;

class StudentAchievementSeeder extends Seeder
{
    public function run()
    {
        $students = Student::all();
        $achievements = Achievement::all();
        foreach ($students as $student) {
            foreach ($achievements->random(5) as $achievement) {
                $student->achievements()->attach($achievement, [
                    'date' => now(),
                    'student_name' => $student->name,
                    'group_name' => $student->group,
                ]);
            }
        }
    }
}
