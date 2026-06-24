<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropOrdersColumnsFromGroupsTable extends Migration
{
    public function up()
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropColumn([
                'orders',
                'orders_tilawe',
                'orders_tilawe_m',
                'orders_tahlil',
                'orders_hifz',
                'orders_traweh_full',
                'orders_tahjd_hours',
                'orders_daily',
                'orders_e_siam',
                'orders_zikr',
                'orders_mkoth',
                'orders_doha',
                'orders_traweh',
            ]);
        });
    }

    public function down()
    {
        Schema::table('groups', function (Blueprint $table) {
            //
        });
    }
}
