<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Seeder;

class GroupSeeder extends Seeder
{
    public function run()
    {
        for ($i = 1; $i < 5; $i++) {
            Group::factory(1)->create([
                'name' => 'group' . $i,
            ]);
        }
    }
}
