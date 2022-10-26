<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLandIdToLandUseChargeAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('land_use_charge_assessment_records', function (Blueprint $table) {
            if(!Schema::hasColumn("land_use_charge_assessment_records","land_id")){
                $table->foreignId("land_id")->nullable();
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
        Schema::table('land_use_charge_assessment_records', function (Blueprint $table) {
            if(Schema::hasColumn("land_use_charge_assessment_records","land_id")){
                $table->dropColumn("land_id");
            }
        });
    }
}
