<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repeat_reward_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('threshold_repeats')->default(50);
            $table->unsignedInteger('period_days')->default(7);
            $table->integer('restricted_coins_per_repeat')->default(1);
            $table->integer('restricted_xp_per_repeat')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repeat_reward_settings');
    }
};
