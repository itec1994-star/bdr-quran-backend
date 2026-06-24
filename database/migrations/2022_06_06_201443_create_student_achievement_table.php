<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStudentAchievementTable extends Migration
{
    public function up()
    {
        Schema::create('student_achievement', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('achievement_id');
            $table->string('student_name');
            $table->string('group_name');
            $table->date('date');
            $table->boolean('dirty')->default(false);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('student_achievement');
    }
}
