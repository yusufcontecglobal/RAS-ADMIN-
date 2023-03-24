<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSubmittedToReassessmentAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reassessment_appeals', function (Blueprint $table) {
            $table->boolean('submitted')->default(false)->comment('Applies to non-revenue users. Whether the Objection has been submitted to revenue or not');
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
            $table->dropColumn('submitted');
        });
    }
}
