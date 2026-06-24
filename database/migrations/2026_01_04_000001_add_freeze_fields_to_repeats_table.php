<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('repeats', 'status')) {
            Schema::table('repeats', function (Blueprint $table) {
                $table->string('status')->default('ACTIVE')->after('points');
            });
        }

        if (! Schema::hasColumn('repeats', 'frozen_at')) {
            Schema::table('repeats', function (Blueprint $table) {
                $table->timestamp('frozen_at')->nullable()->after('status');
            });
        }

        if (! Schema::hasColumn('repeats', 'saved_reps')) {
            Schema::table('repeats', function (Blueprint $table) {
                $table->unsignedInteger('saved_reps')->nullable()->after('frozen_at');
            });
        }

        if (! Schema::hasColumn('repeats', 'revival_progress')) {
            Schema::table('repeats', function (Blueprint $table) {
                $table->unsignedTinyInteger('revival_progress')->nullable()->after('saved_reps');
            });
        }
    }

    public function down(): void
    {
        Schema::table('repeats', function (Blueprint $table) {
            if (Schema::hasColumn('repeats', 'revival_progress')) {
                $table->dropColumn('revival_progress');
            }
            if (Schema::hasColumn('repeats', 'saved_reps')) {
                $table->dropColumn('saved_reps');
            }
            if (Schema::hasColumn('repeats', 'frozen_at')) {
                $table->dropColumn('frozen_at');
            }
            if (Schema::hasColumn('repeats', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
