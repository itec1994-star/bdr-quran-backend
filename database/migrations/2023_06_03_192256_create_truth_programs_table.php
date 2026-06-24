<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTruthProgramsTable extends Migration
{
    public function up()
    {
        Schema::create('truth_programs', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('student_id')->constrained('students');
            $table->double('tarteel_pages');
            $table->boolean('online_ini');
            $table->json('prep_repeat_records_ids');
            $table->json('prep_hifz_records_ids');
            $table->json('quranic_prayer_repeat_records_ids');
            $table->float('prep_time');
            $table->integer('quranic_prayer_r_number');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('truth_programs');
    }
}
