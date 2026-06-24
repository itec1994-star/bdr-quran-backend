<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRamadanStudentPropertiesTable extends Migration
{
    public function up()
    {
        Schema::create('ramadan_student_properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained()->cascadeOnDelete();
            $table->float('new_pages_goal')->nullable();
            $table->float('tilaweh_avg')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('ramadan_student_properties');
    }
}
