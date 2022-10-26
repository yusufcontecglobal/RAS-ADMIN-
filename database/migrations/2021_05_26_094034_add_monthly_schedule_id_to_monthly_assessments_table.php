<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMonthlyScheduleIdToMonthlyAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('monthly_assessments', function (Blueprint $table) {
            $table->unsignedBigInteger('monthly_schedule_id')->nullable()->after('assessment_id');
            $table->foreign('monthly_schedule_id')
                    ->references('id')
                    ->on('monthly_schedules'); 
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('monthly_assessments', function (Blueprint $table) {
            $table->dropColumn('monthly_schedule_id');
        });
    }
}
