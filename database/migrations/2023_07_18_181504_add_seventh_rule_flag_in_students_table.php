<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSeventhRuleFlagInStudentsTable extends Migration
{
    public function up()
    {
        Schema::table('students', function (Blueprint $table) {
            // add a flag to indicate if the seventh rule applies for this student or not
            $table->boolean('seventh_rule_flag')->default(true);
        });
    }

    public function down()
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('seventh_rule_flag');
        });
    }
}
