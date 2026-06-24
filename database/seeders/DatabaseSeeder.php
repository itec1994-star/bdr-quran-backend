<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    protected $toTruncate = [];

    public function run()
    {
        if (App::environment('production')) {
            $this->call(QuranSurahSeeder::class);
            $this->call(PermissionSeeder::class);
        } else {
            foreach ($this->toTruncate as $table) {
                DB::table($table)->truncate();
            }
            $this->call(UserSeeder::class);
            $this->call(GroupSeeder::class);
            $this->call(StudentSeeder::class);
            $this->call(QuranSurahSeeder::class);
            $this->call(RecordSeeder::class);
            $this->call(QuranRecordSeeder::class);
            $this->call(RepeatSeeder::class);
            $this->call(RepeatRecordSeeder::class);
            $this->call(AchievementSeeder::class);
            $this->call(StudentAchievementSeeder::class);
            $this->call(SalahNabiSeeder::class);
            $this->call(NormalProgramSeeder::class);
            $this->call(SilaProgramSeeder::class);
            $this->call(PermissionSeeder::class);
            $this->call(StudentPermissionSeeder::class);
        }
    }
}
