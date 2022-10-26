<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddComputationTypeIdToMDAAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('m_d_a_assessment_records', function (Blueprint $table) {
            $table->foreignId('computation_type_id');
            $table->foreignId('frequency_id');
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
            $table->dropColumn('computation_type_id');
            $table->dropColumn('frequency_id');
        });
    }
}
