<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RenameApprovedToStatusInReassessmentAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reassessment_appeals', function (Blueprint $table) {
            $table->renameColumn('approved', 'status');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('reassessment_appeals', function (Blueprint $table) {
            $table->renameColumn('status', 'approved');
        });
    }
}
