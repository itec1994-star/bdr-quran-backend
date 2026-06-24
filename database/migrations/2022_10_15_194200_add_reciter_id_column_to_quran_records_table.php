<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReciterIdColumnToQuranRecordsTable extends Migration
{
    public function up()
    {
        Schema::table('quran_records', function (Blueprint $table) {
            $table->foreignId('reciter_id')->nullable()->constrained('students')->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::table('quran_records', function (Blueprint $table) {
            //
        });
    }
}
