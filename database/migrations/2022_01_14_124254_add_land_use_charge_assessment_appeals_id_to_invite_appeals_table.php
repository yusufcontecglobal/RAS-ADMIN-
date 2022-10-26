<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLandUseChargeAssessmentAppealsIdToInviteAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('invite_appeals', function (Blueprint $table) {
            $table->foreignId('land_use_charge_assessment_appeals_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('invite_appeals', function (Blueprint $table) {
            //
        });
    }
}
