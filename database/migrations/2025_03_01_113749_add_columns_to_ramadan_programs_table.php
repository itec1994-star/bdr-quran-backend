<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumnsToRamadanProgramsTable extends Migration
{
    public function up()
    {
        Schema::table('ramadan_programs', function (Blueprint $table) {
            $table->float('tikrar_pages')->nullable();
            $table->integer('tikrar_on_faraed')->nullable();
            $table->boolean('zikr_tahajud')->default(false);
        });
    }

    public function down()
    {
        Schema::table('ramadan_programs', function (Blueprint $table) {
            $table->dropColumn(['tikrar_pages', 'tikrar_on_faraed', 'zikr_tahajud']);
        });
    }
}
