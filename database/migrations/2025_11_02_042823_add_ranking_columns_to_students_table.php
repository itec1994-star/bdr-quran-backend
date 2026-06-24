<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->unsignedInteger('system_wide_rank')->nullable()->after('coins');
            $table->unsignedInteger('group_rank')->nullable()->after('system_wide_rank');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['system_wide_rank', 'group_rank']);
        });
    }
};
