<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class MakeCorrectionFileUploadAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('file_upload_appeals', function (Blueprint $table) {
            if (Schema::hasColumn('file_upload_appeals', 'capital_gain_assessments_id')) {
                $table->dropColumn('capital_gain_assessments_id');
            }

            if (!Schema::hasColumn('file_upload_appeals', 'capital_gain_assessment_appeals_id')) {
                $table->foreignId('capital_gain_assessment_appeals_id')->nullable();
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
        //
        Schema::table('file_upload_appeals',function(Blueprint $table){
            if (!Schema::hasColumn('file_upload_appeals', 'capital_gain_assessment_appeals_id')) {
                $table->foreignId('capital_gain_assessment_appeals_id')->nullable();
            }
        });
    }
}
