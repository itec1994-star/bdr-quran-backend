<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSilaProgramsTable extends Migration
{
    public function up()
    {
        Schema::create('sila_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->boolean('tawasul_parents');
            $table->boolean('siwak');
            $table->integer('iqam_salah');
            $table->boolean('doaa_abi_dardaa');
            $table->integer('athkar_salah');
            $table->boolean('aafat_lisan');
            $table->integer('salah_in_mubah');
            $table->integer('salah_in_time');
            $table->boolean('qadaa_hajat_alakh');
            $table->boolean('ibtisama');
            $table->boolean('drink_sitting');
            $table->boolean('mukuth');
            $table->integer('ayat_kursi');
            $table->boolean('thanks');
            $table->integer('doaa_tawajoh');
            $table->boolean('salam');
            $table->boolean('istishfaa');
            $table->boolean('aadab_tarik');
            $table->boolean('isbagh_wodoo');
            $table->boolean('basmalah');
            $table->boolean('keep_in_wodoo');
            $table->boolean('bir_parents');
            $table->boolean('tahleel');
            $table->boolean('sleep_sunan');
            $table->boolean('taridat');
            $table->double('points')->default(0);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('sila_programs');
    }
}
