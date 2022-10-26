<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStampdutyAssessmentIdIfNotExistsToInviteAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('invite_appeals', function (Blueprint $table) {
            if (!Schema::hasColumn('invite_appeals', 'stampduty_assessment_appeals_id')) {
                $table->foreignId('stampduty_assessment_appeals_id');
            }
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
            if (Schema::hasColumn('invite_appeals', 'stampduty_assessment_appeals_id')) {
                $table->dropColumn('stampduty_assessment_appeals_id');
            }
        });
    }
}
