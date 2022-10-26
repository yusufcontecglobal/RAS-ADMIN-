<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddExpectedAnnualTaxColumnToAnnualReturnScheduleRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('annual_return_schedule_records', function (Blueprint $table) {
            $table->double('expected_annual_tax')->default(0.00);
            $table->double('expected_monthly_tax')->default(0.00);
             $table->double('monthly_total_relief')->default(0.00);
             $table->double('annual_total_relief')->default(0.00);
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
            $table->dropColumn('expected_annual_tax');
            $table->dropColumn('expected_monthly_tax');
            $table->dropColumn('monthly_total_relief');
            $table->dropColumn('annual_total_relief');
        });
    }
}
