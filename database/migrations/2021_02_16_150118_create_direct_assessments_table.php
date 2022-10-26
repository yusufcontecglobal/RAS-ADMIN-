<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDirectAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('direct_assessments', function (Blueprint $table) {

            $table->id();

            $table->string('taxpayer_id');

            $table->date('due_date')->comment('Date the assessment is due');
            $table->string('assessment_id')->comment('the ID shown on assessment invoice');            
            
            $table->integer('status')->default(0)->comment('0: Default, 1: Appealed');

            $table->double('gross_income')->default(0);
            $table->double('non_taxable_income')->default(0);
            $table->double('taxable_income')->default(0);
            $table->double('amount_due');

            $table->string('assessment_type');

            $table->unsignedBigInteger('individual_id')->comment('where it was generated');
            $table->unsignedBigInteger('created_by')->comment('user that generated the assessment');
            $table->unsignedBigInteger('created_by_app_id')->comment('where it was generated');
            
            $table->foreign('individual_id')
                    ->references('id')
                    ->on('individuals');

            $table->foreign('created_by')
                    ->references('id')
                    ->on('users');

            $table->foreign('created_by_app_id')
                    ->references('id')
                    ->on('applications'); 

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
        Schema::dropIfExists('direct_assessments');
    }
}
