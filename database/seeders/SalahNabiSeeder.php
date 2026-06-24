<?php

namespace Database\Seeders;

use App\Models\SalahNabi;
use App\Models\Student;
use Illuminate\Database\Seeder;

class SalahNabiSeeder extends Seeder
{
    public function run()
    {
        $students = Student::all();
        foreach ($students as $std) {
            SalahNabi::factory(rand(0, 5))->create([
                'student_id' => $std->id,
            ]);
        }
    }
}
