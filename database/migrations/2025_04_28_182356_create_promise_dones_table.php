<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePromiseDonesTable extends Migration
{
    public function up()
    {
        Schema::create('promise_dones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promise_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('promise_dones');
    }
}
