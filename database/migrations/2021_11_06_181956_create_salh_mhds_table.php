<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSalhMhdsTable extends Migration
{
    public function up()
    {
        Schema::create('salh_mhds', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');

            $table->integer('amount');
            $table->date('date')->default(now());

            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');

        });
    }

    public function down()
    {
        Schema::dropIfExists('salh_mhds');
    }
}
