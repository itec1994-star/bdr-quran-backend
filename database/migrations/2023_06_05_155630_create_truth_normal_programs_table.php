<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTruthNormalProgramsTable extends Migration
{
    public function up()
    {
        Schema::create('truth_normal_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('truth_program_id')->constrained()->cascadeOnDelete();
            $table->integer('faraed');
            $table->integer('sunan');
            $table->double('mokoth');
            $table->boolean('bakarah');
            $table->boolean('anaam');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('truth_normal_programs');
    }
}
