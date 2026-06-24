<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddZikrHoursToRamadanProgramsTable extends Migration
{
    public function up()
    {
        Schema::table('ramadan_programs', function (Blueprint $table) {
            $table->float('zikr_hours')->nullable();
        });
    }

    public function down()
    {
        Schema::table('ramadan_programs', function (Blueprint $table) {
            //
        });
    }
}
