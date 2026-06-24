<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFjrOnMosqColumnToProgramsTable extends Migration
{
    public function up()
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->boolean('fjr_on_mosq');
        });
    }

    public function down()
    {
        Schema::table('programs', function (Blueprint $table) {
            //
        });
    }
}
