<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSomeColumnsToAnnualReturnScheduleRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('annual_return_schedule_records', function (Blueprint $table) {
            $columnsToBeRemoved = ['monthly_income','date_promoted'];//this is coming from the project requirement changes
            foreach($columnsToBeRemoved as $col){
                if (Schema::hasColumn('annual_return_schedule_records', $col)) {
                    $table->dropColumn($col);
                }
            }
            $table->double('pension')->default(0.00)->nullable();
            $table->double('cra')->default(0.00)->nullable()->comment('Consolidated Relief Allowance CRA');
            $table->double('life_assurance')->default(0.00)->nullable();
            $table->double('nhf')->default(0.00)->nullable()->comment('housing plan');
            $table->double('nhis')->default(0.00)->nullable()->comment('health plans');
            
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
            $columnsToBeRemoved = ['pension','cra','life_assurance','nhf','nhis'];
            foreach($columnsToBeRemoved as $col){
                if (Schema::hasColumn('annual_return_schedule_records', $col)) {
                    $table->dropColumn($col);
                }
            }
            if (!Schema::hasColumn('annual_return_schedule_records', 'monthly_income')) {
                $table->double('monthly_income')->default(0.00);
            }
            if (!Schema::hasColumn('annual_return_schedule_records', 'date_promoted')) {
                $table->date('date_promoted');
            }
         
        });
    }
}
