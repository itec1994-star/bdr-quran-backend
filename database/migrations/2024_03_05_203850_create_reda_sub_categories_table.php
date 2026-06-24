<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRedaSubCategoriesTable extends Migration
{
    public function up()
    {
        Schema::create('reda_sub_categories', function (Blueprint $table) {
            $table->id();
            // parent category
            $table->foreignId('reda_category_id')->constrained();
            $table->string('name');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('reda_sub_categories');
    }
}
