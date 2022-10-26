<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyCommentsToStatusColumnReassessmentAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reassessment_appeals', function(Blueprint $table) {
            $table->string('status')->comment('1: accepted, 2: rejected, 3: Invite For Meeting')->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('status_column_reassessment_appeals', function (Blueprint $table) {
            //
        });
    }
}
