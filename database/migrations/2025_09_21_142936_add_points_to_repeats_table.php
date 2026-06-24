<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repeats', function (Blueprint $table) {
            $table->unsignedInteger('points')->default(0)->after('repeats');
        });

        // Populate points column with repeats * surah pages count * config('reward.repeat')
        DB::statement('
            UPDATE repeats
            SET points = (
                SELECT repeats.repeats * quran_surahs.pages * ' . config('reward.repeat') . '
                FROM quran_surahs
                WHERE quran_surahs.name = repeats.name
            )
            WHERE EXISTS (
                SELECT 1
                FROM quran_surahs
                WHERE quran_surahs.name = repeats.name
            )
        ');
    }

    public function down(): void
    {
        Schema::table('repeats', function (Blueprint $table) {
            $table->dropColumn('points');
        });
    }
};
