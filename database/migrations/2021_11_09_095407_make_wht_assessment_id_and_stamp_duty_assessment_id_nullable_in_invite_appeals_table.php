<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class MakeWhtAssessmentIdAndStampDutyAssessmentIdNullableInInviteAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('invite_appeals', function (Blueprint $table) {
            $table->foreignId('stampduty_assessment_appeals_id')->nullable()->change();
            $table->foreignId('wht_assessment_appeal_id')->nullable()->change();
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
