<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLeagueMatchesTable extends Migration
{
    public function up()
    {
        Schema::create('league_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('league_round_id')->constrained()->cascadeOnDelete();
            $table->foreignId('first_id')->constrained('students')->cascadeOnDelete();
            $table->double('first_hifz_goal');
            $table->double('first_hifz_result')->nullable();
            $table->double('first_repeat_goal');
            $table->double('first_repeat_result')->nullable();
            $table->double('first_result_percentage')->nullable();
            $table->integer('first_points')->nullable();
            $table->foreignId('second_id')->nullable()->constrained('students')->cascadeOnDelete();
            $table->double('second_hifz_goal')->nullable();
            $table->double('second_hifz_result')->nullable();
            $table->double('second_repeat_goal')->nullable();
            $table->double('second_repeat_result')->nullable();
            $table->double('second_result_percentage')->nullable();
            $table->integer('second_points')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('league_matches');
    }
}
