<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

class DropDailyProgramTable extends Migration
{
    public function up()
    {
        //
        Schema::dropIfExists('daily_programs');

    }

    public function down()
    {
        //
    }
}
