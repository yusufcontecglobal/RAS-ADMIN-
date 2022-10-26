<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMonthlySchedulesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('monthly_schedules', function (Blueprint $table) {
            
            $table->id();

            // 0: not forwarded by anyone at all
            // 1: forwarded to editor
            // 2: forwarded to manager
            $table->integer('forwarded_to')
                 ->comment('0: not forwarded by anyone at all. 1: forwarded to editor. 2: forwarded to manager');

            // 0: assessment NOT generated for this schedule. Still open
            // 1: assessment generated for this schedule. Case closed
            $table->boolean('assessment_status')
                  ->default(false)
                  ->comment('0: assessment NOT generated for this schedule. Still open. 1: assessment generated for this schedule. Case closed');

            // date-time the schedule was forwarded 
            // updates as schedule is forwoarded back and forth
            $table->timestamp('date_forwarded')
                  ->comment('Date-time the schedule was forwarded. Updates as schedule is forwoarded back and forth');

            // 0: inactive, 1: active
            $table->boolean('status')->default(true)->comment('0: inactive, 1: active');

            // schedule is for which month of which year.
            $table->date('due_date')
                  ->comment('Schedule is for which month of which year');

            $table->unsignedBigInteger('created_by_app_id')->nullable()->comment('which application id created this');
            $table->foreign('created_by_app_id')->references('id')->on('applications')->onDelete('SET NULL');

            // id of the editor/manager in the 
            // organisation that forwarded the schedule
            $table->unsignedBigInteger('user_id')->comment('id of the editor/manager in the organisation that forwarded the schedule');
            $table->foreign('user_id')
                    ->references('id')
                    ->on('users');

            $table->unsignedBigInteger('corporate_id');
            $table->foreign('corporate_id')
                    ->references('id')
                    ->on('corporates')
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
        Schema::dropIfExists('monthly_schedules');
    }
}
