<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTruthTicketsTable extends Migration
{
    public function up()
    {
        Schema::create('truth_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students');
            $table->date('date');
            $table->enum('category', ['tarteel', 'prep', 'quranic_prayer', 'online', 'situation', 'lost_time', 'program']);
            $table->double('tickets');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('truth_tickets');
    }
}
