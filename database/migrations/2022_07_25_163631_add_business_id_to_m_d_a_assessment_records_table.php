<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBusinessIdToMDAAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('m_d_a_assessment_records', function (Blueprint $table) {
            if (!Schema::hasColumn("m_d_a_assessment_records","business_id")) {
                $table->foreignId("business_id");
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
        Schema::table('m_d_a_assessment_records', function (Blueprint $table) {
            if (Schema::hasColumn("m_d_a_assessment_records","business_id")) {
                $table->dropColumn('column');("business_id");
            }
        });
    }
}
