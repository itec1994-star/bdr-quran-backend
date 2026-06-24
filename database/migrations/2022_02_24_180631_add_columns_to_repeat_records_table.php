<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumnsToRepeatRecordsTable extends Migration
{
    public function up()
    {
        Schema::table('repeat_records', function (Blueprint $table) {
            $table->float('mark')->nullable();
            $table->string('notes')->nullable();

        });
    }

    public function down()
    {
        Schema::table('repeat_records', function (Blueprint $table) {
            $table->dropColumn('mark');
            $table->dropColumn('notes');
        });
    }
}
