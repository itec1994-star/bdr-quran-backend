<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTypeAndStatusToQuranAndRepeatRecords extends Migration
{
    public function up()
    {
        Schema::table('quran_records', function (Blueprint $table) {
            $table->enum('type', ['normal', 'home'])->default('normal');
            $table->enum('status', ['draft', 'accepted', 'declined'])->default('accepted');
        });
        Schema::table('repeat_records', function (Blueprint $table) {
            $table->enum('type', ['normal', 'home'])->default('normal');
            $table->enum('status', ['draft', 'accepted', 'declined'])->default('accepted');
        });
    }

    public function down()
    {
        Schema::table('quran_records', function (Blueprint $table) {
            $table->dropColumn('type');
            $table->dropColumn('status');
        });
        Schema::table('repeat_records', function (Blueprint $table) {
            $table->dropColumn('type');
            $table->dropColumn('status');
        });
    }
}
