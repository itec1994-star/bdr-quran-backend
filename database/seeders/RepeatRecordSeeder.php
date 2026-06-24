<?php

namespace Database\Seeders;

use App\Models\Repeat;
use App\Models\RepeatRecord;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class RepeatRecordSeeder extends Seeder
{
    public function run()
    {
        RepeatRecord::query()->truncate();
        $repeats = Repeat::all();
        foreach ($repeats as $repeat) {
            for ($i = 0; $i < $repeat->repeats; $i++) {
                RepeatRecord::factory()->create([
                    'repeat_id' => $repeat->id,
                    'repeats' => 1,
                    'name' => $repeat->name,
                    'date' => Carbon::parse($repeat->last_repeat)->addDays(-2 * $i)->toDate(),
                    'total' => $i + 1,
                ]);
            }
        }
    }
}
