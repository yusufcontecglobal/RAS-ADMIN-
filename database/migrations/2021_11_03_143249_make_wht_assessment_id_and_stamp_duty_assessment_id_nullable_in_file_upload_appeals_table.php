<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class MakeWhtAssessmentIdAndStampDutyAssessmentIdNullableInFileUploadAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Schema::table('file_upload_appeals', function (Blueprint $table) {
        //     $table->foreignId('stampduty_assessment_appeals_id')->nullable()->change();
        //     $table->foreignId('wht_assessment_appeals_id')->nullable()->change();
        // });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('file_upload_appeals', function (Blueprint $table) {
            //
        });
    }
}
