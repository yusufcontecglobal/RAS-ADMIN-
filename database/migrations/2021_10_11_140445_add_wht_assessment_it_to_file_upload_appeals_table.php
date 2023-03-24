<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddWhtAssessmentItToFileUploadAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('file_upload_appeals', function (Blueprint $table) {
            $table->foreignId('wht_assessment_id');
        });
        
        Schema::table('wht_assessment_appeals', function (Blueprint $table) {
            if (Schema::hasColumn('wht_assessment_appeals', 'file_url')) {
              $table->dropColumn('file_url');   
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
            if (Schema::hasColumn('file_upload_appeals', 'wht_assessment_id')) {
                $table->dropColumn('wht_assessment_id');
            }
        });
    }
}
