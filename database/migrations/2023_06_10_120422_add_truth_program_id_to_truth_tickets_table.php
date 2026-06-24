<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddTruthProgramIdToTruthTicketsTable extends Migration
{
    public function up()
    {
        Schema::table('truth_tickets', function (Blueprint $table) {
            $table->foreignId('truth_program_id')->after('id')->nullable()->constrained()->cascadeOnDelete();
        });

        DB::statement('update truth_tickets
            set truth_program_id = (
                select id from truth_programs
                    where truth_tickets.student_id = truth_programs.student_id
                    and truth_tickets.date = truth_programs.date
            )');
    }

    public function down()
    {
        Schema::table('truth_tickets', function (Blueprint $table) {
            $table->dropForeign('truth_tickets_truth_program_id_foreign');
            $table->dropColumn('truth_program_id');
        });
    }
}
