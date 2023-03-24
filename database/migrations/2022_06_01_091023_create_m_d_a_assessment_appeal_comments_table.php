<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMDAAssessmentAppealCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('m_d_a_assessment_appeal_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->text('comment');
            $table->foreignId('mda_assessment_appeals_id');
            $table->foreignId('taxpayer_id');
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
        Schema::dropIfExists('m_d_a_assessment_appeal_comments');
    }
}
