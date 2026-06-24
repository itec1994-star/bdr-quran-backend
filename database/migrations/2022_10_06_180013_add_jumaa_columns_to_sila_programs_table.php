<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddJumaaColumnsToSilaProgramsTable extends Migration
{
    public function up()
    {
        Schema::table('sila_programs', function (Blueprint $table) {
            $table->boolean('jumaa_tabkeer')->default(false);
            $table->boolean('jumaa_kahef')->default(false);
            $table->boolean('jumaa_ightisal')->default(false);
            $table->boolean('jumaa_salah_nabi')->default(false);
        });
    }

    public function down()
    {
        Schema::table('sila_programs', function (Blueprint $table) {
            $table->removeColumn('jumaa_tabkeer');
            $table->removeColumn('jumaa_kahef');
            $table->removeColumn('jumaa_ightisal');
            $table->removeColumn('jumaa_salah_nabi');
        });
    }
}
