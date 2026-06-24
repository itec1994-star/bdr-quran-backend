<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMujahadaToRamadanProgramsTable extends Migration
{
    public function up()
    {
        Schema::rename('ramadan_bir_situations', 'ramadan_situations');
        Schema::table('ramadan_situations', function (Blueprint $table) {
            $table->enum('type', ['bir', 'mujahada'])->after('title');
        });

        Schema::table('ramadan_programs', function (Blueprint $table) {
            $table->enum('mujahada_color', ['green', 'yellow', 'red'])->nullable()->after('bir_color');
            $table->integer('mujahada_points')->default(0)->after('bir_color');
        });
    }

    public function down()
    {
        Schema::table('ramadan_situations', function (Blueprint $table) {
            $table->dropColumn('type');
        });
        Schema::rename('ramadan_situations', 'ramadan_bir_situations');
    }
}
