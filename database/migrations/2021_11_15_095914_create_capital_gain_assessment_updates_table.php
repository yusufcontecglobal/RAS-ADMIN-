<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCapitalGainAssessmentUpdatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('capital_gain_assessment_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_office_id');
            $table->foreignId('created_by_app_id');
            $table->string('taxpayer_id')->nullable();
            $table->foreignId('capital_gain_assessment_id');
            $table->date('capital_gain_objection_date')->nullable();
            $table->double('capital_gain_assessment_amount')->default(0.00);
            $table->double('capital_gain_objection_amount')->default(0.00);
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
        Schema::dropIfExists('capital_gain_assessment_updates');
    }
}
