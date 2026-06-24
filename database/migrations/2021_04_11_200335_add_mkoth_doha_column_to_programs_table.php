<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMkothDohaColumnToProgramsTable extends Migration
{
    public function up()
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->boolean('mkoth_doha');
        });
    }

    public function down()
    {
        Schema::table('programs', function (Blueprint $table) {
            //
        });
    }
}
