<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddYearToAnnualReturnScheduleRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('annual_return_schedule_records', function (Blueprint $table) {
            $date = Carbon::now()->year -1;
            $table->string('year')->default($date)->comment('The year the schedule were menth for');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('annual_return_schedule_records', function (Blueprint $table) {
            $table->dropColumn('year');
        });
    }
}
