<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateQuranSurahsTable extends Migration
{
    public function up()
    {
        Schema::create('quran_surahs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->float('pages');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('quran_surahs');
    }
}
