<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWhtAssessmentUpdatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('wht_assessment_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collector_id')->comment('this is referencing either the individuals or corporates table');
            $table->foreignId('contributor_id')->comment('this is referencing either the individuals or corporates table');
            $table->foreignId('collector_business_id')->nullable()->comment('this is referencing the businesses table');
            $table->foreignId('contributor_business_id')->nullable()->comment('this is referencing the businesses table');
            $table->foreignId('invoice_id');
            $table->foreignId('wht_assessment_id');
            $table->string('wht_objection_file')->nullable();
            $table->string('wht_objection_description')->nullable();
            $table->string('wht_objection_reason')->nullable();
            $table->double('wht_objection_amount')->default(0.00);
            $table->double('wht_reassessment_amount')->default(0.00);
            $table->date('wht_objection_date')->nullable();
            $table->foreignId('tax_office_id');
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
        Schema::dropIfExists('wht_assessment_updates');
    }
}
