<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTikrarPagesGoalToRamadanStudentPropertiesTable extends Migration
{
    public function up()
    {
        Schema::table('ramadan_student_properties', function (Blueprint $table) {
            $table->float('tikrar_pages_goal')->nullable();
        });
    }

    public function down()
    {
        Schema::table('ramadan_student_properties', function (Blueprint $table) {
            $table->dropColumn('tikrar_pages_goal');
        });
    }
}
