<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLandUseChargeAssessmentAppealCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('land_use_charge_assessment_appeal_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('taxpayer_id');
            $table->text('comment');
            $table->foreignId('land_use_charge_assessment_appeals_id');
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
        Schema::dropIfExists('land_use_charge_assessment_appeal_comments');
    }
}
