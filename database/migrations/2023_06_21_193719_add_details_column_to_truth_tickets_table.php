<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddDetailsColumnToTruthTicketsTable extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE truth_tickets MODIFY COLUMN category enum('tarteel', 'quranic_prayer', 'online', 'situation', 'lost_time', 'program', 'spend', 'custom')");
        Schema::table('truth_tickets', function (Blueprint $table) {
            $table->text('details')->after('category')->nullable();
        });
    }

    public function down()
    {
        DB::statement("ALTER TABLE truth_tickets MODIFY COLUMN category enum('tarteel', 'prep', 'quranic_prayer', 'online', 'situation', 'lost_time', 'program')");
        Schema::table('truth_tickets', function (Blueprint $table) {
            $table->dropColumn('details');
        });
    }
}
