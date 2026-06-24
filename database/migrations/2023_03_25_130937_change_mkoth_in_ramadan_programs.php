<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeMkothInRamadanPrograms extends Migration
{
    public function up()
    {
        Schema::table('ramadan_programs', function (Blueprint $table) {
            $table->float('mkoth')->change();
        });
    }

    public function down()
    {
        Schema::table('ramadan_programs', function (Blueprint $table) {
            $table->boolean('mkoth')->change();
        });
    }
}
