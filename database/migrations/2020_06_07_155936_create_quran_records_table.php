<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateQuranRecordsTable extends Migration
{
    public function up()
    {
        Schema::create('quran_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('record_id');

            $table->date('date')->default(now());

            $table->float('new_pages')->default(0);
            $table->float('old_pages')->default(0);
            $table->float('repeat_pages')->default(0);
            $table->float('makhzon_pages')->default(0);
            $table->float('rabt_pages')->default(0);

            $table->float('points')->default(0);

            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('record_id')->references('id')->on('records')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('quran_records');
    }
}
