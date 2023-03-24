<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCreatedAppIdToMdaAssessmentAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('m_d_a_assessment_appeals', function (Blueprint $table) {
            if(!Schema::hasColumn("m_d_a_assessment_appeals","created_by_app_id")){
                $table->foreignId("created_by_app_id");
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
        Schema::table('m_d_a_assessment_appeals', function (Blueprint $table) {
            
            if(!Schema::hasColumn("m_d_a_assessment_appeals","created_by_app_id")){
                $table->dropColumn("created_by_app_id");
            }
        });
    }
}
