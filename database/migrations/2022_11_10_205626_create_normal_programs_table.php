<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNormalProgramsTable extends Migration
{
    public function up()
    {
        Schema::create('normal_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->integer('faraed');
            $table->integer('sunan');
            $table->double('tahajud');
            $table->boolean('duha');
            $table->boolean('awabeen');
            $table->boolean('witr');
            $table->double('qiam');
            $table->double('mokoth');
            $table->boolean('bakarah');
            $table->boolean('anaam');
            $table->boolean('siam');
            $table->double('awrad');
            $table->double('hifz');
            $table->boolean('zikr');
            $table->float('zikr_hours')->nullable();
            $table->boolean('mokoth_duha');
            $table->double('points')->default(0);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('normal_programs');
    }
}
