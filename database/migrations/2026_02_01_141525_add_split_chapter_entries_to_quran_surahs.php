<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddSplitChapterEntriesToQuranSurahs extends Migration
{
    public function up()
    {
        // Add split chapter entries for يونس, هود, and النحل
        $splitChapters = [
            ['name' => 'يونس 1', 'pages' => 7],
            ['name' => 'يونس 2', 'pages' => 6.5],
            ['name' => 'هود 1', 'pages' => 7.5],
            ['name' => 'هود 2', 'pages' => 6.5],
            ['name' => 'النحل 1', 'pages' => 7.5],
            ['name' => 'النحل 2', 'pages' => 7],
        ];

        foreach ($splitChapters as $chapter) {
            DB::table('quran_surahs')->insert([
                'name' => $chapter['name'],
                'pages' => $chapter['pages'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down()
    {
        // Remove the split chapter entries
        DB::table('quran_surahs')->whereIn('name', [
            'يونس 1',
            'يونس 2',
            'هود 1',
            'هود 2',
            'النحل 1',
            'النحل 2',
        ])->delete();
    }
}
