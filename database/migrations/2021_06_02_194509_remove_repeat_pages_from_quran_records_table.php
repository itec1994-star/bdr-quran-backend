<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RemoveRepeatPagesFromQuranRecordsTable extends Migration
{
    public function up()
    {
        Schema::table('quran_records', function (Blueprint $table) {
            $table->dropColumn('repeat_pages');
            $table->string('details')->nullable();
            $table->integer('onlines')->default(0);
            $table->boolean('finish_hw');
        });
    }

    public function down()
    {
        Schema::table('quran_records', function (Blueprint $table) {
            //
        });
    }
}
