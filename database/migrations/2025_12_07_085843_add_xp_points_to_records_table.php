<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('records', function (Blueprint $table) {
            // Add xp_points column to store XP separately from coins
            // This allows different multipliers for coins vs XP
            $table->integer('xp_points')->default(0)->after('points');
        });

        // Migrate existing data: copy points to xp_points for all non-bonus, non-redemption records
        // This maintains backward compatibility
        DB::statement("
            UPDATE records
            SET xp_points = points
            WHERE category NOT IN ('bonus', 'redemption')
        ");
    }

    public function down(): void
    {
        Schema::table('records', function (Blueprint $table) {
            $table->dropColumn('xp_points');
        });
    }
};
