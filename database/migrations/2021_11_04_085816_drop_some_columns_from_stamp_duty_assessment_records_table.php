<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropSomeColumnsFromStampDutyAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('stamp_duty_assessment_records', function (Blueprint $table) {
            $columns = ['rate','instrument_type','rate_type'];
            foreach($columns as $col){
                if (Schema::hasColumn('stamp_duty_assessment_records', $col)) {
                    $table->dropColumn($col);
                }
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
        Schema::table('stamp_duty_assessment_records', function (Blueprint $table) {
            //
        });
    }
}
