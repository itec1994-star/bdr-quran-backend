<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Student;
use Illuminate\Database\Seeder;

class StudentPermissionSeeder extends Seeder
{
    public function run()
    {
        $students = Student::all();
        $permissions = Permission::all();
        foreach ($students as $student) {
            $student->permissions()->attach($permissions->firstwhere('name', 'access_' . $student->group));
            foreach ($permissions->random(2) as $permission) {
                if ($permission->name != 'access_' . $student->group) {
                    $student->permissions()->attach($permission);
                }
            }
        }
    }
}
