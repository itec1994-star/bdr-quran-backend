<?php

namespace Database\Seeders;

use App\Models\Record;
use App\Models\Student;
use Illuminate\Database\Seeder;

class RecordSeeder extends Seeder
{
    public function run()
    {
        $students = Student::all();
        foreach ($students as $std) {
            Record::factory(rand(0, 5))->create([
                'student_id' => $std->id,
            ]);
        }
    }
}
