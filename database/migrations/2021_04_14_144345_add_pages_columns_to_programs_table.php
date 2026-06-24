<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPagesColumnsToProgramsTable extends Migration
{
    public function up()
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->float('new_pages')->nullable();
            $table->float('tikrar_pages')->nullable();
        });
    }

    public function down()
    {
        Schema::table('programs', function (Blueprint $table) {
            //
        });
    }
}
