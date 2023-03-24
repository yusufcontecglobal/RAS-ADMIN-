<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RenameConsolidatedAllowanceToCraInDARecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_a_records', function (Blueprint $table) {
            $table->renameColumn('consolidated_allowance', 'cra');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('d_a_records', function (Blueprint $table) {
            $table->renameColumn('cra', 'consolidated_allowance');
        });
    }
}
