<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMdaAssessmentIdToInvoiceAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('invite_appeals', function (Blueprint $table) {
            $table->foreignId('mda_assessment_appeals_id')->nullable();
        });

        Schema::table('file_upload_appeals', function (Blueprint $table) {
            $table->foreignId('mda_assessment_appeals_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('invite_appeals', function (Blueprint $table) {
            $table->dropColumn('mda_assessment_appeals_id');
        });
        Schema::table('file_upload_appeals', function (Blueprint $table) {
            $table->dropColumn('mda_assessment_appeals_id');
        });
    }
}
