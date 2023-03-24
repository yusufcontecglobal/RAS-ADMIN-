<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLandUseChargeAssessmentAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('land_use_charge_assessment_appeals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by_app_id');
            $table->foreignId('user_id')->comment('The primary ID of the athenticated user');
            $table->foreignId('tax_office_id')->comment('The Tax Office ID of the athenticated user');
            $table->string('taxpayer_id');
            $table->integer('status')->default(0)->comment('0: default, 1 : Accepted, 2: Rejected, 3: Invited for meeting');
            $table->foreignId('land_use_charge_assessment_id');
            $table->tinyInteger('submitted')->default(0);
            $table->string('message_title')->nullable();
            $table->text('message')->nullable();
            $table->string('admin_message')->nullable();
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
        Schema::dropIfExists('land_use_charge_assessment_appeals');
    }
}
