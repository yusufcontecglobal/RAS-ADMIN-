<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaxpayerIdToLandUseChargeAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('land_use_charge_assessment_records', function (Blueprint $table) {
            if(!Schema::hasColumn('land_use_charge_assessment_records','taxpayer_id')){
                $table->string('taxpayer_id');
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
            //
            if(Schema::hasColumn('land_use_charge_assessment_records','taxpayer_id')){
                $table->dropColumn('taxpayer_id');
            }
        });
    }
}
