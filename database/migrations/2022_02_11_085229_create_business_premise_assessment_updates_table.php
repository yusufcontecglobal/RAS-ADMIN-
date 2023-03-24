<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBusinessPremiseAssessmentUpdatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('business_premise_assessment_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_office_id');
            $table->string('taxpayer_id');
            $table->foreignId('created_by_app_id');
            $table->foreignId('business_premise_assessment_id');
            $table->double('business_premise_assessment_amount')->default(0.00)->comment('The amount reassessed after objection approval');
            $table->double('business_premise_objection_amount')->default(0.00)->comment("The amount that objection was raised against");
            $table->dateTime('business_premise_assessment_objection_date')->comment('The date this objection was approved. It will always the current time stamp');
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
        Schema::dropIfExists('business_premise_assessment_updates');
    }
}
