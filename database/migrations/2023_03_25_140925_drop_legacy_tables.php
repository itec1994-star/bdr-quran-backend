<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DropLegacyTables extends Migration
{
    public function up()
    {
        Schema::dropIfExists('rules');
        Schema::dropIfExists('ramadan_archives');

        $old = DB::table('salh_mhds')->get();
        DB::table('salah_nabis')->insert($old->map(function ($item) {
            return [
                'student_id' => $item->student_id,
                'date' => $item->date,
                'quantity' => $item->amount,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ];
        })->toArray());

        Schema::dropIfExists('salh_mhds');
    }

    public function down()
    {
        //
    }
}
