<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RedaCategoriesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('reda_categories')->insert([
            ['name' => 'عاطفي'],
            ['name' => 'خدماتي'],
            ['name' => 'مادي'],
        ]);
    }
}
