<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCapitalGainAssessmentAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('capital_gain_assessment_appeals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taxpayer_primary_id');
            $table->foreignId('user_id');
            $table->foreignId('created_by_app_id');
            $table->string('taxpayer_id');
            $table->integer('status')->comment('0: default, 1 : Accepted, 2: Rejected, 3: Invited for meeting')->default(0);
            $table->foreignId('capital_gain_assessment_id');
            $table->tinyInteger('submitted')->default(0);
            $table->string('message_title');
            $table->text('message');
            $table->text('admin_message');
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
        Schema::dropIfExists('capital_gain_assessment_appeals');
    }
}
