<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSurahNameColumnToQuranRecordsTable extends Migration
{
    public function up()
    {
        Schema::table('quran_records', function (Blueprint $table) {
            $table->string('name');
        });
    }

    public function down()
    {
        Schema::table('quran_records', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }
}
