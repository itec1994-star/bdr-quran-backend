<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Add total_earned_coins column after coins
            // This tracks lifetime earnings and is used for rankings
            //
            // Behavior:
            // - Increases when positive records are created (earnings)
            // - Decreases when records are deleted/corrected (negative records in quran/reading/skills/program/bonus)
            // - Does NOT decrease for redemptions (negative records in 'redemption' category)
            $table->integer('total_earned_coins')->default(0)->after('coins');
        });

        // Populate total_earned_coins with current coins value for existing students
        // This is correct because coins already reflects all additions and deletions
        DB::statement('UPDATE students SET total_earned_coins = coins WHERE total_earned_coins = 0');
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('total_earned_coins');
        });
    }
};
