<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRedaRecordsTable extends Migration
{
    public function up()
    {
        Schema::create('reda_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('reda_item_id');
            $table->integer('points');
            $table->integer('count');
            $table->timestamps();

            $table->foreign('reda_item_id')->references('id')->on('reda_items')->onDelete('cascade');
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');

        });
    }

    public function down()
    {
        Schema::dropIfExists('reda_records');
    }
}
