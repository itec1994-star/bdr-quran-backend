<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLostTimeToNormalProgramsTable extends Migration
{
    public function up()
    {
        Schema::table('normal_programs', function (Blueprint $table) {
            $table->double('lost_time')->default(0)->after('mokoth_duha');
        });
    }

    public function down()
    {
        Schema::table('normal_programs', function (Blueprint $table) {
            $table->dropColumn('lost_time');
        });
    }
}
