<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStudyColumnToRamadanProgramsTable extends Migration
{
    public function up()
    {
        Schema::table('ramadan_programs', function (Blueprint $table) {
            $table->float('study')->nullable()->after('bir_color');
        });
    }

    public function down()
    {
        Schema::table('ramadan_programs', function (Blueprint $table) {
            $table->dropColumn('study');
        });
    }
}
