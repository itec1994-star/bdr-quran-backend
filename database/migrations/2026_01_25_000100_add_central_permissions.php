<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $existsCentral = DB::table('permissions')->where('name', 'access_centralized_entry')->exists();
        if (! $existsCentral) {
            DB::table('permissions')->insert([
                'name' => 'access_centralized_entry',
                'slug' => 'الدخول المركزي',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $existsPoints = DB::table('permissions')->where('name', 'access_points_management')->exists();
        if (! $existsPoints) {
            DB::table('permissions')->insert([
                'name' => 'access_points_management',
                'slug' => 'إدارة النقاط',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('name', [
            'access_centralized_entry',
            'access_points_management',
        ])->delete();
    }
};
