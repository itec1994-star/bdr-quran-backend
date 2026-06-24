<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repeat_records', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable()->after('repeat_id');
        });

        DB::statement('
            UPDATE repeat_records
            SET student_id = (
                SELECT student_id
                FROM repeats
                WHERE repeats.id = repeat_records.repeat_id
            )
        ');

        // Make student_id not nullable and add foreign key constraint
        Schema::table('repeat_records', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable(false)->change();
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('repeat_records', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->dropColumn('student_id');
        });
    }
};
