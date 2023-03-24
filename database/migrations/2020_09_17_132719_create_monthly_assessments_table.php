<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMonthlyAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     * 
     * duplicate records are neccessary.
     * we can go back in time to fetch a specific assessment records
     *
     * @return void
     */
    public function up()
    {
        Schema::create('monthly_assessments', function (Blueprint $table) {
            $table->id();

            // ASESSMENT INFO

            // assessment is for which month of which year?
            // this, along with corporate id, can also be used to 
            // select a specific assessment records
            $table->date('due_date')->comment('which month of which year is this record for');

            // 0: inactive, 1: active
            $table->boolean('status')->default(true)->comment('0: inactive, 1: active');

            // 0: not paid, 1: paid
            $table->boolean('payment_status')->default(false)->comment('0: NOT paid, 1: paid');

            // calculated
            $table->double('monthly_tax_due')->nullable();

            // the id shown on assessment invoice
            $table->string('assessment_id')->comment('the id shown on assessment invoice');

            // RELATIONSHIPS

            // user that generated the assessment
            $table->unsignedBigInteger('user_id')->comment('user that generated the assessment');
            $table->foreign('user_id')
                    ->references('id')
                    ->on('users');

            // for which corporate?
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
        Schema::dropIfExists('monthly_assessments');
    }
}
