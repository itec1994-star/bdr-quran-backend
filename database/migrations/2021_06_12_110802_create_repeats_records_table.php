<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRepeatsRecordsTable extends Migration
{
    public function up()
    {
        Schema::create('repeat_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('repeat_id');

            $table->string('name');
            $table->integer('repeats');
            $table->date('date');

            $table->timestamps();

            $table->foreign('repeat_id')->references('id')->on('repeats')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('repeats_records');
    }
}
