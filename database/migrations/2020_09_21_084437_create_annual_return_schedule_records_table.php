<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAnnualReturnScheduleRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('annual_return_schedule_records', function (Blueprint $table) {
            $table->id();

            $table->double('monthly_income');
            $table->double('annual_gross_income');
            $table->double('annual_tax_paid');
            $table->integer('months');

            // for which employee?
            $table->unsignedBigInteger('employee_id');
            $table->foreign('employee_id')
                    ->references('id')
                    ->on('employees')
                    ->onDelete('CASCADE');

            // taxpayer_id is useful to identify employee
            // during bulk upload
            $table->string('taxpayer_id');

            // for which assessment?
            $table->unsignedBigInteger('annual_return_schedule_id');
            $table->foreign('annual_return_schedule_id')
                    ->references('id')
                    ->on('annual_return_schedules')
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
        Schema::dropIfExists('annual_return_schedule_records');
    }
}
