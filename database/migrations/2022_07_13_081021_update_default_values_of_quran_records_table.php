<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

class UpdateDefaultValuesOfQuranRecordsTable extends Migration
{
    public function up()
    {
        //
        Schema::table('quran_records', function ($table) {
            $table->float('new_pages')->default(0)->change();
            $table->float('new_first_half')->default(0)->change();
            $table->float('old_pages')->default(0)->change();
            $table->float('rabt_pages')->default(0)->change();
            $table->boolean('finish_hw')->default(false)->change();
            $table->boolean('finish_repeats_hw')->default(false)->change();
        });
    }

    public function down()
    {
        //
    }
}
