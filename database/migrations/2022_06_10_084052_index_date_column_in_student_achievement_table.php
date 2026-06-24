<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class IndexDateColumnInStudentAchievementTable extends Migration
{
    public function up()
    {
        Schema::table('student_achievement', function (Blueprint $table) {
            $table->index(['date']);
        });
    }

    public function down()
    {
        Schema::table('student_achievement', function (Blueprint $table) {
            //
        });
    }
}
