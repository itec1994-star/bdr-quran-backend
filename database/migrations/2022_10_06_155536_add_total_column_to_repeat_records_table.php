<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTotalColumnToRepeatRecordsTable extends Migration
{
    public function up()
    {
        Schema::table('repeat_records', function (Blueprint $table) {
            $table->integer('total')->default(0);
        });
    }

    public function down()
    {
        Schema::table('repeat_records', function (Blueprint $table) {
            $table->removeColumn('total');
        });
    }
}
