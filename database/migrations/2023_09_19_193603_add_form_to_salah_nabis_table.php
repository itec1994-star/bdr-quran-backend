<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFormToSalahNabisTable extends Migration
{
    public function up()
    {
        Schema::table('salah_nabis', function (Blueprint $table) {
            $table->text('form')->nullable()->after('quantity');
        });
    }

    public function down()
    {
        Schema::table('salah_nabis', function (Blueprint $table) {
            $table->dropColumn('form');
        });
    }
}
