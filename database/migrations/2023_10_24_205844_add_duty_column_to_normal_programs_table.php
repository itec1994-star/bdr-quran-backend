<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDutyColumnToNormalProgramsTable extends Migration
{
    public function up()
    {
        Schema::table('normal_programs', function (Blueprint $table) {
            $table->double('duty')->default(0);
        });
    }

    public function down()
    {
        Schema::table('normal_programs', function (Blueprint $table) {
            $table->dropColumn('duty');
        });
    }
}
