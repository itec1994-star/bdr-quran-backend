<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run()
    {
        Permission::factory()->create(['name' => 'access_dashboard', 'slug' => 'إضافة سجلات']);
        Permission::factory()->create(['name' => 'can_add_records', 'slug' => 'الوصول إلى لوحة التحكم']);
        Permission::factory()->create(['name' => 'access_centralized_entry', 'slug' => 'الدخول المركزي']);
        Permission::factory()->create(['name' => 'access_points_management', 'slug' => 'إدارة النقاط']);

        $groups = Group::all();
        foreach ($groups as $group) {
            Permission::factory()->create([
                'name' => 'access_' . $group->name,
                'slug' => 'مجموعة ' . $group->slug,
            ]);
        }
    }
}
