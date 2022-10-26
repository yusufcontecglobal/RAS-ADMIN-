<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSomeColumnsToAnnualReturnAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('annual_return_assessment_records', function (Blueprint $table) {
            if (Schema::hasColumn('annual_return_assessment_records', 'monthly_income')) {
                $table->dropColumn('monthly_income');
            }
            $table->foreignId('business_id');
            $table->double('expected_annual_tax')->default(0.00);
            $table->double('expected_monthly_tax')->default(0.00);
            $table->double('total_annual_income')->default(0.00);
            $table->double('total_monthly_income')->default(0.00);
            $table->double('annual_total_relief')->default(0.00);
            $table->double('monthly_total_relief')->default(0.00);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('annual_return_assessment_records', function (Blueprint $table) {
            $table->dropColumn('business_id');
            $table->dropColumn('expected_annual_tax');
            $table->dropColumn('expected_monthly_tax');
            $table->dropColumn('total_annual_income');
            $table->dropColumn('total_monthly_income');
            $table->dropColumn('annual_total_relief');
            $table->dropColumn('monthly_total_relief');
        });
    }
}
