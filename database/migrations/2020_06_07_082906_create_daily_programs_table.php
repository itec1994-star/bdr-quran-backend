<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDailyProgramsTable extends Migration
{
    public function up()
    {
        Schema::create('daily_programs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('record_id');

            $table->date('date')->default(now());

            $table->integer('fraed')->default(0);
            $table->integer('sinan')->default(0);
            $table->float('tahjd')->default(0);
            $table->boolean('doha');
            $table->boolean('awabeen');
            $table->boolean('wetr');
            $table->float('qiam')->default(0);
            $table->float('mkoth')->default(0);
            $table->boolean('bakara');
            $table->boolean('anaam');
            $table->boolean('siam');
            $table->float('awrad')->default(0);
            $table->float('hifz')->default(0);

            $table->integer('slah_mhd')->default(0);
            $table->boolean('istishfa');
            $table->boolean('sleep_sinan');
            $table->boolean('stay_wado');
            $table->boolean('sinan_wado');
            $table->integer('iqamet_alsalah')->default(0);
            $table->integer('doaa_tawajoh')->default(0);
            $table->integer('ayet_alkursi')->default(0);
            $table->integer('after_pray_33')->default(0);
            $table->integer('salah_awal_wakt')->default(0);
            $table->integer('salah_wakt_mubah')->default(0);
            $table->boolean('hajet_akh');
            $table->boolean('tawasol_parents');
            $table->boolean('tawasol_brother');
            $table->boolean('adab_tareek');
            $table->boolean('basmaleh');
            $table->boolean('ibtisameh');
            $table->boolean('tahlil_100');
            $table->boolean('doaa_himaye');
            $table->boolean('shukr');
            $table->boolean('siwak');
            $table->boolean('shurb_jalis');

            $table->boolean('ghisl_aljomaa');
            $table->boolean('suret_alkhef');
            $table->boolean('tabkir_jomaa');
            $table->boolean('jalset_aljomaa');

            $table->float('mark');
            $table->float('sila_mark');
            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('record_id')->references('id')->on('records')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('daily_programs');
    }
}
