<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLandUseChargeAssessmentTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('land_use_charge_assessment_types', function (Blueprint $table) {
            $table->id();
            $table->string('land_rate_type');
            $table->string('frequency')->comment('either on off charge, yearly charge, or reccurrent charges');
            $table->string('computation_type')->comment('they are three type: Fix, Variable, Dependent');
            $table->string('rate')->comment('rate to be expressed in percentage');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('land_use_charge_assessment_types');
    }
}
