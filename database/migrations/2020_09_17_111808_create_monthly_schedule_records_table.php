<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMonthlyScheduleRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('monthly_schedule_records', function (Blueprint $table) {
            $table->id();
           
            // these can change at any time in employees table and the change can
            // affect accuracy of schedule records, hence, repeating them here
            $table->double('gross_income')->default(0);
            $table->double('nhis')->default(0);
            $table->double('nhf')->default(0);
            $table->double('pension')->default(0);
            $table->double('cra')->default(0);     

            // for which employee?
            $table->unsignedBigInteger('employee_id');
            $table->foreign('employee_id')
                    ->references('id')
                    ->on('employees')
                    ->onDelete('CASCADE');

            // for which schedule?
            $table->unsignedBigInteger('schedule_id');
            $table->foreign('schedule_id')
                    ->references('id')
                    ->on('monthly_schedules')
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
        Schema::dropIfExists('monthly_schedule_records');
    }
}
