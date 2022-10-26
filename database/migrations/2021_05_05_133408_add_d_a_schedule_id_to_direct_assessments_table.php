<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDAScheduleIdToDirectAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('direct_assessments', function (Blueprint $table) {
            $table->unsignedBigInteger('d_a_schedule_id')->nullable();
            $table->foreign('d_a_schedule_id')
                    ->references('id')
                    ->on('d_a_schedules'); 
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('direct_assessments', function (Blueprint $table) {
            $table->dropColumn('d_a_schedule_id');
        });
    }
}
