<?php

namespace Database\Seeders;

use App\Models\QuranRecord;
use App\Models\Student;
use Illuminate\Database\Seeder;

class QuranRecordSeeder extends Seeder
{
    public function run()
    {
        $students = Student::all();
        foreach ($students as $std) {
            $records = $std->records;
            foreach ($records as $record) {
                if ($record->category == 'quran') {
                    QuranRecord::factory()->create([
                        'student_id' => $std->id,
                        'record_id' => $record->id,
                        'date' => $record->date,
                    ]);
                }
            }
        }
    }
}
