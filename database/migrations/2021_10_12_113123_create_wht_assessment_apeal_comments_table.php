<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWhtAssessmentApealCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('wht_assessment_apeal_comments', function (Blueprint $table) {
                $table->id();
                
                
                $table->unsignedBigInteger('user_id')->comment('id of the editor/manager in the organisation that approved/rejected the objection');
                $table->foreign('user_id')
                ->references('id')
                ->on('users');
                
                $table->foreignId('wht_assessment_appeal_id');
                
                $table->foreignId('collector_id')->comment("Primary id of the collector"); 
                $table->string("collector_taxpayer_id")->comment('taxpayer id of the collector. This can be an individual or corporate taxpayer');
                $table->text('comment');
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
        Schema::dropIfExists('wht_assessment_apeal_comments');
    }
}
