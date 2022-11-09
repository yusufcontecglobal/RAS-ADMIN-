<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRevenueTypeIdToMDAAssessmentsRecords extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('m_d_a_assessment_records', function (Blueprint $table) {
            if(!Schema::hasColumn("m_d_a_assessment_records","revenue_type_id")){
                $table->foreignId("revenue_type_id")->nullable();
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
        Schema::table('m_d_a_assessment_records', function (Blueprint $table) {
            if(!Schema::hasColumn("m_d_a_assessment_records","revenue_type_id")){
                $table->dropColumn("revenue_type_id");
            }
            //
        });
    }
}
