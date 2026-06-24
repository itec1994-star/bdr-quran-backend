<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStartDayColumnToGroupsTable extends Migration
{
    public function up()
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->integer('start_day')->default(6);
        });
    }

    public function down()
    {
        Schema::table('groups', function (Blueprint $table) {
            //
        });
    }
}
