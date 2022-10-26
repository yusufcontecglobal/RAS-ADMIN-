<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddWhtAssessmentIdToInviteApealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
         Schema::table('invite_appeals', function (Blueprint $table) {
            if(!Schema::hasColumn('invite_appeals', 'wht_assessment_appeal_id')) {
                $table->foreignId('wht_assessment_appeal_id');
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
            if (Schema::hasColumn('invite_apeals', 'wht_assessment_appeal_id')) {
                $table->dropColumn('wht_assessment_appeal_id');
            }
        });
    }
}
