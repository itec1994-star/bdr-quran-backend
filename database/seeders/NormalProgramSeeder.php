<?php

namespace Database\Seeders;

use App\Models\NormalProgram;
use App\Models\Student;
use Illuminate\Database\Seeder;

class NormalProgramSeeder extends Seeder
{
    public function run()
    {
        $students = Student::all();
        foreach ($students as $std) {
            $programs = NormalProgram::factory(rand(0, 5))->create([
                'student_id' => $std->id,
            ]);
            foreach ($programs as $program) {
                $program->calculatePoints();
            }
        }
    }
}
