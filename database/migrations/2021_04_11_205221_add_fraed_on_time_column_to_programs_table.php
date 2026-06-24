<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFraedOnTimeColumnToProgramsTable extends Migration
{
    public function up()
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->integer('fraed_on_time')->default(0);
        });
    }

    public function down()
    {
        Schema::table('programs', function (Blueprint $table) {
            //
        });
    }
}
