<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTruthLostTimesTable extends Migration
{
    public function up()
    {
        Schema::create('truth_lost_times', function (Blueprint $table) {
            $table->id();
            $table->foreignId('truth_program_id')->constrained()->cascadeOnDelete();
            $table->double('hours');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('truth_lost_times');
    }
}
