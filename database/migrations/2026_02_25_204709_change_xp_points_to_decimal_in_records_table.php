<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('records', function (Blueprint $table) {
            $table->decimal('xp_points', 10, 2)->default(0)->change();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->decimal('xp', 10, 2)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('records', function (Blueprint $table) {
            $table->integer('xp_points')->default(0)->change();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->integer('xp')->default(0)->change();
        });
    }
};
