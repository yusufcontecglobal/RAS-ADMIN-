<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLandUseChargeAssessmentUpdatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('land_use_charge_assessment_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_office_id');
            $table->string('taxpayer_id');
            $table->foreignId('created_by_app_id');
            $table->foreignId('land_use_charge_assessment_id');
            $table->double('land_use_charge_assessment_amount')->default(0.00)->comment('The amount reassessed after objection approval');
            $table->double('land_use_charge_objection_amount')->default(0.00)->comment("The amount that objection was raised against");
            $table->dateTime('land_use_charge_assessment_objection_date')->comment('The date this objection was approved. It will always the current time stamp');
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
        Schema::dropIfExists('land_use_charge_assessment_updates');
    }
}
