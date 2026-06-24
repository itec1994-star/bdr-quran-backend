<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRepeatsTable extends Migration
{
    public function up()
    {
        Schema::create('repeats', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');

            $table->string('name');
            $table->integer('repeats');
            $table->date('last_repeat');

            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('repeats');
    }
}
