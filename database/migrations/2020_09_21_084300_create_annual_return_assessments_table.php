<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAnnualReturnAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('annual_return_assessments', function (Blueprint $table) {
            
            $table->id();

            // annual return is for which year?
            // this, along with corporate id, can also be used to 
            // select a specific annual return records
            
            $table->date('due_date')->comment('the year the annual return is for');

            // 0: inactive, 1: active
            $table->boolean('status')->default(true)->comment('0: inactive, 1: active');

            // 0: still open, 1: all ok and case closed, 3: reassessment issued
            $table->boolean('revenue_board_approval_status')->default(false)->comment('0: still open, 1: all ok and case closed, 2: reassessment issued');

            // calculated
            $table->double('annual_tax_due')->nullable()->comment('sum total of annual tax due for the year');


            // the id shown on assessment invoice
            $table->string('annual_return_id')->comment('the id shown on assessment invoice');

            // RELATIONSHIPS

            // user that generated the annual return
            $table->unsignedBigInteger('user_id')->comment('user that generated the annual return');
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
        Schema::dropIfExists('annual_return_assessments');
    }
}
