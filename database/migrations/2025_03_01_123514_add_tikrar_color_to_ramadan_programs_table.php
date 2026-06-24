<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTikrarColorToRamadanProgramsTable extends Migration
{
    public function up()
    {
        Schema::table('ramadan_programs', function (Blueprint $table) {
            $table->enum('tikrar_color', ['green', 'yellow', 'red'])->nullable();
        });
    }

    public function down()
    {
        Schema::table('ramadan_programs', function (Blueprint $table) {
            $table->dropColumn('tikrar_color');
        });
    }
}
