<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddDateToRedaRecordsTable extends Migration
{
    public function up()
    {
        Schema::table('reda_records', function (Blueprint $table) {
            // Step 1: Add the new 'date' column. It's nullable for now to handle existing records.
            $table->date('date')->nullable();
        });

        // Step 2: Update existing records to set the 'date' column equal to 'created_at' date.
        DB::table('reda_records')->update(['date' => DB::raw('DATE(created_at)')]);

        // Optional: If you prefer, after updating you can alter the 'date' column to not be nullable.
        // This step is optional and depends on your application's requirements.
        Schema::table('reda_records', function (Blueprint $table) {
            $table->date('date')->nullable(false)->change();
        });
    }

    public function down()
    {
        Schema::table('reda_records', function (Blueprint $table) {
            $table->dropColumn('date');
        });
    }
}
