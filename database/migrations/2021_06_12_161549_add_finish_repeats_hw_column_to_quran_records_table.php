<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFinishRepeatsHwColumnToQuranRecordsTable extends Migration
{
    public function up()
    {
        Schema::table('quran_records', function (Blueprint $table) {
            $table->boolean('finish_repeats_hw');
        });
    }

    public function down()
    {
        Schema::table('quran_records', function (Blueprint $table) {
            //
        });
    }
}
