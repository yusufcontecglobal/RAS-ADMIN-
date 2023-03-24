<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMonthlyScheduleCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('monthly_schedule_comments', function (Blueprint $table) {
            $table->id();
            
            $table->text('comment');

            $table->unsignedBigInteger('user_id')->comment('id of the editor/manager in the organisation that forwarded the schedule');
            $table->foreign('user_id')
                    ->references('id')
                    ->on('users')
                    ->onDelete('CASCADE');

            $table->unsignedBigInteger('schedule_id');
            $table->foreign('schedule_id')
                    ->references('id')
                    ->on('monthly_schedules')
                    ->onDelete('CASCADE');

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
        Schema::dropIfExists('monthly_schedule_comments');
    }
}
