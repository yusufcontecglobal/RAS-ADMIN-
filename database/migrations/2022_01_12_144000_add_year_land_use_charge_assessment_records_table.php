<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddYearLandUseChargeAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('land_use_charge_assessment_records', function (Blueprint $table) {
            if(!Schema::hasColumn('land_use_charge_assessment_records','assessment_year')){
                $table->string('assessment_year');
            }
        });
        Schema::table('land_use_charge_assessments', function (Blueprint $table) {
            if(!Schema::hasColumn('land_use_charge_assessments','assessment_year')){
                $table->string('assessment_year');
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
            if(Schema::hasColumn('land_use_charge_assessment_records','assessment_year')){
                $table->dropColumn('assessment_year');
            }
        });
        Schema::table('land_use_charge_assessments', function (Blueprint $table) {
            if(Schema::hasColumn('land_use_charge_assessment_records','assessment_year')){
                $table->dropColumn('assessment_year');
            }
        });
    }
}
