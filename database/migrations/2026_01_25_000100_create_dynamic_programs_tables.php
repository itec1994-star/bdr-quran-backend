<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dynamic_programs')) {
            Schema::create('dynamic_programs', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->json('fields')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('dynamic_program_assignments')) {
            Schema::create('dynamic_program_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dynamic_program_id')->constrained('dynamic_programs')->cascadeOnDelete();
                $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['dynamic_program_id', 'group_id'], 'dp_assign_unique');
            });
        }

        if (! Schema::hasTable('dynamic_program_submissions')) {
            Schema::create('dynamic_program_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dynamic_program_id')->constrained('dynamic_programs')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->date('date');
                $table->json('selections');
                $table->integer('total_gems')->default(0);
                $table->timestamps();
                $table->unique(['dynamic_program_id', 'student_id', 'date'], 'dp_sub_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dynamic_program_submissions');
        Schema::dropIfExists('dynamic_program_assignments');
        Schema::dropIfExists('dynamic_programs');
    }
};
