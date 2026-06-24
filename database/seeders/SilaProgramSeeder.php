<?php

namespace Database\Seeders;

use App\Models\SilaProgram;
use App\Models\Student;
use Illuminate\Database\Seeder;

class SilaProgramSeeder extends Seeder
{
    public function run()
    {
        $students = Student::all();
        foreach ($students as $std) {
            $programs = SilaProgram::factory(rand(0, 5))->create([
                'student_id' => $std->id,
            ]);
            foreach ($programs as $program) {
                $program->calculatePoints();
            }
        }
    }
}
