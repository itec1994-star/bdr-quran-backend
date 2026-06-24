<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLeagueRoundsTable extends Migration
{
    public function up()
    {
        Schema::create('league_rounds', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('group');
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['scheduled', 'active', 'ended'])->default('scheduled');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('league_rounds');
    }
}
