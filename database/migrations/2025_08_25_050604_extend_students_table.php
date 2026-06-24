<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->after('name', function (Blueprint $table) {
                $table->string('landline')->nullable();
                $table->string('home_address_area')->nullable();
                $table->decimal('home_address_latitude', 9, 7)->nullable();
                $table->decimal('home_address_longitude', 10, 7)->nullable();
                $table->unsignedSmallInteger('year_of_birth')->nullable();
                $table->unsignedInteger('attendance_count')->default(0);
            });
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'landline',
                'home_address_area',
                'home_address_latitude',
                'home_address_longitude',
                'year_of_birth',
                'attendance_count',
            ]);
        });
    }
};
