<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStampdutyAssessmentAppealsIdToFileUploadAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('file_upload_appeals', function (Blueprint $table) {
            if(Schema::hasColumn('file_upload_appeals', 'stampduty_assessment_appeals_id')) {
            }else{
                $table->foreignId('stampduty_assessment_appeals_id');

            }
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
            if (Schema::hasColumn('file_upload_appeals', 'stampduty_assessment_appeals_id')) {
                $table->dropColumn('stampduty_assessment_appeals_id');
            }
        });
    }
}
