<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMethodColumnToRepeatRecordsTable extends Migration
{
    public function up()
    {
        Schema::table('repeat_records', function (Blueprint $table) {
            $table->enum('method', ['l', 'o', 'p', 's'])->nullable();
        });
    }

    public function down()
    {
        Schema::table('repeat_records', function (Blueprint $table) {
            //
        });
    }
}
