<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Rename total_earned_coins to xp
            // XP (experience points) tracks lifetime achievements and is used for rankings
            // Unlike total_earned_coins, XP does NOT include bonus points
            $table->renameColumn('total_earned_coins', 'xp');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Revert xp back to total_earned_coins
            $table->renameColumn('xp', 'total_earned_coins');
        });
    }
};
