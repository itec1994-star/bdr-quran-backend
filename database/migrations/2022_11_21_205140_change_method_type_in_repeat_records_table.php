<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class ChangeMethodTypeInRepeatRecordsTable extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE repeat_records MODIFY COLUMN method ENUM('l', 'o', 'p', 's', 'h')");
    }

    public function down()
    {
        DB::statement("ALTER TABLE repeat_records MODIFY COLUMN method ENUM('l', 'o', 'p', 's')");
    }
}
