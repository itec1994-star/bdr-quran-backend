<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddNewFirstHalfColumnToQuranRecord extends Migration
{
    public function up()
    {
        Schema::table('quran_records', function (Blueprint $table) {
            $table->float('new_first_half')->default(0);
        });
    }

    public function down()
    {
        Schema::table('quran_record', function (Blueprint $table) {
            //
        });
    }
}
