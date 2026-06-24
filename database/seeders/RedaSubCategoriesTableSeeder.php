<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RedaSubCategoriesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('reda_sub_categories')->insert([
            [
                'name' => 'مسؤولياتك الشخصية',
                'reda_category_id' => 2,
            ],
            [
                'name' => 'أعمال ذكورية',
                'reda_category_id' => 2,
            ],
            [
                'name' => 'أعمال منزلية',
                'reda_category_id' => 2,
            ],
            [
                'name' => 'مساعدة بخدمات الأهل الخاصة',
                'reda_category_id' => 2,
            ],
            [
                'name' => 'مساعدة بالأخوة',
                'reda_category_id' => 2,
            ],
        ]);
    }
}
