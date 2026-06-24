<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIsCountableAndIconToRedaItemsTable extends Migration
{
    public function up()
    {
        Schema::table('reda_items', function (Blueprint $table) {
            $table->boolean('is_countable')->default(false);
            $table->string('icon')->nullable();
        });
    }

    public function down()
    {
        Schema::table('reda_items', function (Blueprint $table) {
            //
        });
    }
}
