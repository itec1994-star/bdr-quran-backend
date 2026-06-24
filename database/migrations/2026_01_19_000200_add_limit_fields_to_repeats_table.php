<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repeats', function (Blueprint $table) {
            if (! Schema::hasColumn('repeats', 'limit_started_at')) {
                $table->timestamp('limit_started_at')->nullable()->after('revival_progress');
            }

            if (! Schema::hasColumn('repeats', 'limit_base_count')) {
                $table->unsignedInteger('limit_base_count')->default(0)->after('limit_started_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('repeats', function (Blueprint $table) {
            if (Schema::hasColumn('repeats', 'limit_base_count')) {
                $table->dropColumn('limit_base_count');
            }

            if (Schema::hasColumn('repeats', 'limit_started_at')) {
                $table->dropColumn('limit_started_at');
            }
        });
    }
};
