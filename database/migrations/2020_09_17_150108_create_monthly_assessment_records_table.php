<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMonthlyAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // this table looks similar to schedule_records table, but
        // the schedule records maintains one record per employee, hence
        // schedule_records table uses the latest employee details

        // going back to check an old assessment records, employee details, as well as schedule_records table might have changed

        Schema::create('monthly_assessment_records', function (Blueprint $table) {
            $table->id();

            // these values changes over time and the change can
            // affect accuracy of assessment records, hence, repeating them here
            $table->double('gross_income')->default(0);
            $table->double('nhis')->default(0);
            $table->double('nhf')->default(0);
            $table->double('pension')->default(0);
            $table->double('cra')->default(0);  

            // calculated
            $table->double('nontaxable_income');
            $table->double('taxable_income');
            $table->double('monthly_tax_due');

            // for which employee?
            $table->unsignedBigInteger('employee_id');
            $table->foreign('employee_id')
                    ->references('id')
                    ->on('employees');

            // for which assessment?
            $table->unsignedBigInteger('assessment_id');
            $table->foreign('assessment_id')
                    ->references('id')
                    ->on('monthly_assessments')
                    ->onDelete('CASCADE');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('monthly_assessment_records');
    }
}
