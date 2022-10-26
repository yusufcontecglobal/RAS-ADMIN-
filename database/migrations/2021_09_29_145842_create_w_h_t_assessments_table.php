<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWhtAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('wht_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collector_id')->comment('this is referencing either the individuals or corporates table');
            $table->foreignId('contributor_id')->comment('this is referencing either the individuals or corporates table');
            $table->foreignId('collector_business_id')->nullable()->comment('this is referencing the businesses table');
            $table->foreignId('contributor_business_id')->nullable()->comment('this is referencing the businesses table');
            $table->date('date_generated');
            $table->string('generated_from');
            $table->string('wht_assessment_id');
            $table->double('amount_to_pay')->default(0.00);
            $table->double('amount_paid')->default(0.00);
            $table->double('balance')->default(0.00);
            $table->enum('status', ['paid', 'pending'])->default('pending');
            $table->foreignId('invoice_id')->nullable();
            $table->foreignId('wht_upload_id'); //This field was changed.
            $table->foreignId('tax_office_id');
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
        Schema::dropIfExists('wht_assessments');
    }
}
