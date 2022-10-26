<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeWhtAssessmentIdToWhtAssessmentAppealIdInFileUploadAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('file_upload_appeals', function (Blueprint $table) {
            if (Schema::hasColumn('file_upload_appeals', 'wht_assessment_id')) {
                $table->dropColumn('wht_assessment_id');
            }
            //create  
             $table->foreignId('wht_assessment_appeals_id')->rename();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('file_upload_appeals', function (Blueprint $table) {
            if (Schema::hasColumn('file_upload_appeals', 'wht_assessment_appeals_id')) {
                $table->dropColumn('wht_assessment_appeals_id');
            }
        });
    }
}
