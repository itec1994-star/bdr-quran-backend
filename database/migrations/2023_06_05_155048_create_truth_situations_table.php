<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTruthSituationsTable extends Migration
{
    public function up()
    {
        Schema::create('truth_situations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('truth_program_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['parents', 'siblings', 'chores']);
            $table->boolean('is_positive');
            $table->text('description');
            $table->boolean('is_corrected');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('truth_situations');
    }
}
