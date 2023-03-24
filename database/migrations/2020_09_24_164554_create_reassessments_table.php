<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReassessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        Schema::create('reassessments', function (Blueprint $table) {
            $table->id();

            // 0: not forwarded by anyone at all
            // 1: forwarded to editor
            // 2: forwarded to manager
            $table->integer('forwarded_to')
                 ->comment('0: not forwarded by anyone at all. 1: forwarded to editor. 2: forwarded to manager');

            // date-time the schedule was forwarded 
            // updates as schedule is forwoarded back and forth
            $table->timestamp('date_forwarded')
                  ->comment('Date-time the schedule was forwarded. Updates as schedule is forwoarded back and forth');

            // 0: reassessment NOT active. 
            // 1: reassessment active
            $table->boolean('active')
                  ->default(false)
                  ->comment('0: reassessment NOT active. 1: reassessment active.');

            // 0: reassessment NOT closed. Still open. 
            // 1: reassessment closed. Case closed
            $table->boolean('approved')
                  ->default(false)
                  ->comment('0: reassessment NOT closed. Still open. 1: reassessment closed. Case closed');

            $table->unsignedBigInteger('corporate_id');
            $table->foreign('corporate_id')
                    ->references('id')
                    ->on('corporates')
                    ->onDelete('CASCADE');

            $table->unsignedBigInteger('annual_return_assessment_id');
            $table->foreign('annual_return_assessment_id')
                    ->references('id')
                    ->on('annual_return_assessments')
                    ->onDelete('CASCADE');

            $table->unsignedBigInteger('user_id')->comment('id of the user taking this action');
            $table->foreign('user_id')
                    ->references('id')
                    ->on('users');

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
        Schema::dropIfExists('reassessments');
    }
}
