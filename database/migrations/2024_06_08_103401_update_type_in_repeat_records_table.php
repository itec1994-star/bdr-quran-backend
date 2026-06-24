<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class UpdateTypeInRepeatRecordsTable extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE repeat_records MODIFY COLUMN method ENUM('l', 'o', 'p', 's', 'h', 'm')");
    }

    public function down()
    {
        DB::statement("ALTER TABLE repeat_records MODIFY COLUMN method ENUM('l', 'o', 'p', 's', 'h')");
    }
}
