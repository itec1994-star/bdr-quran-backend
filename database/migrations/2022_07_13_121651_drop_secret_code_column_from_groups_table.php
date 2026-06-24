<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropSecretCodeColumnFromGroupsTable extends Migration
{
    public function up()
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropColumn('secret_code');
        });
    }

    public function down()
    {
        Schema::table('groups', function (Blueprint $table) {
            //
        });
    }
}
