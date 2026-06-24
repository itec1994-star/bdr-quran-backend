<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RecreateRamadanProgramsTable extends Migration
{
    public function up()
    {
        Schema::create('ramadan_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->float('mark')->nullable();
            // 1. suhbah
            $table->integer('tilaweh');
            $table->integer('tilaweh_m');
            $table->float('hifz');
            $table->float('suhbah_hours')->nullable();
            $table->enum('suhbah_color', ['green', 'yellow', 'red'])->nullable();
            // 2. new
            $table->float('new_pages');
            $table->enum('new_color', ['green', 'yellow', 'red'])->nullable();
            // 3. normal program
            $table->float('tahajud');
            $table->boolean('mkoth');
            $table->integer('taraweh');
            $table->boolean('taraweh_full');
            $table->integer('tahlil');
            $table->integer('faraed');
            $table->integer('sunan');
            $table->boolean('duha');
            $table->boolean('awabeen');
            $table->boolean('wetr');
            $table->integer('faraed_on_time');
            $table->boolean('zikr');
            $table->boolean('fajr_on_mosque');
            $table->boolean('mokoth_duha');
            $table->boolean('suhur_on_time');
            $table->enum('program_color', ['green', 'yellow', 'red'])->nullable();
            // 4. eSiam
            $table->float('e_siam');
            $table->enum('e_siam_color', ['green', 'yellow', 'red'])->nullable();
            // 5. Bir situations
            $table->integer('bir_points')->nullable();
            $table->enum('bir_color', ['green', 'yellow', 'red'])->nullable();

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('ramadan_programs');
    }
}
