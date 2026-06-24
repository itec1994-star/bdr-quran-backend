<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRamadanBirSituationsTable extends Migration
{
    public function up()
    {
        Schema::create('ramadan_bir_situations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ramadan_program_id')->constrained()->cascadeOnDelete();
            $table->text('title');
            $table->boolean('positive');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('ramadan_bir_situations');
    }
}
