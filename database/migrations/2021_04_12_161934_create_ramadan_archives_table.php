<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRamadanArchivesTable extends Migration
{
    public function up()
    {
        Schema::create('ramadan_archives', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('record_id');

            $table->date('date')->default(now());

            $table->enum('e_siam', ['100%', '-30', '-60', '-120', '0%']);
            $table->float('hifz')->default(0);
            $table->integer('tilawe')->default(0);
            $table->integer('tilawe_m')->default(0);
            $table->boolean('zikr');
            $table->integer('traweh')->default(0);
            $table->boolean('traweh_full');
            // $table->boolean('doaa');
            $table->float('tahjd_hours')->default(0);
            $table->boolean('mkoth');
            $table->boolean('doha');
            $table->boolean('awabeen');
            $table->boolean('wetr');
            $table->integer('fraed')->default(0);
            $table->integer('sinan')->default(0);
            $table->integer('tahlil')->default(0);
            $table->boolean('mkoth_doha');
            $table->integer('fraed_on_time')->default(0);

            $table->float('mark');
            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('record_id')->references('id')->on('records')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('ramadan_archives');
    }
}
