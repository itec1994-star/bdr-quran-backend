<?php

namespace Database\Seeders;

use App\Models\QuranSurah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuranSurahSeeder extends Seeder
{
    public function run()
    {
        DB::table('quran_surahs')->truncate();
        $data = json_decode(file_get_contents(storage_path() . '/quran_data.json'));
        foreach ($data->data as $surah) {
            QuranSurah::factory(1)->create([
                'name' => $surah->name,
                'pages' => $surah->pages,
            ]);
        }
    }
}
