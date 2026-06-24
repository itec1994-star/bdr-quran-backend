<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddQuranicPrayerPagesToTruthProgramsTable extends Migration
{
    public function up()
    {
        Schema::table('truth_programs', function (Blueprint $table) {
            $table->double('quranic_prayer_pages')->after('quranic_prayer_r_number')->nullable();
        });
    }

    public function down()
    {
        Schema::table('truth_programs', function (Blueprint $table) {
            $table->dropColumn('quranic_prayer_pages');
        });
    }
}
