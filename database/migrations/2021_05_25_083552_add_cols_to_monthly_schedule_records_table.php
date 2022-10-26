<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColsToMonthlyScheduleRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('monthly_schedule_records', function (Blueprint $table) {
            $table->double('total_income')->default(0);
            $table->double('life_assurance')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('monthly_schedule_records', function (Blueprint $table) {
            $table->dropColumn('total_income');
            $table->dropColumn('life_assurance');
        });
    }
}
