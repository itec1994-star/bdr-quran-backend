<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRedaItemsTable extends Migration
{
    public function up()
    {
        Schema::create('reda_items', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('description')->nullable();
            $table->integer('points');
            $table->unsignedBigInteger('reda_category_id');
            $table->unsignedBigInteger('reda_sub_category_id')->nullable();
            $table->boolean('is_negative');
            $table->timestamps();

            $table->foreign('reda_category_id')->references('id')->on('reda_categories')->onDelete('cascade');
            $table->foreign('reda_sub_category_id')->references('id')->on('reda_sub_categories')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('reda_items');
    }
}
