<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBUsinessPremissAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('business_premiss_assessment_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->comment('The business assessment is to be generated against')->constrained();
            $table->string('business_premise_assessment_id');
            $table->double('transaction_amount')->default(0.00)->comment('The amount supplied as input from users');
            $table->double('tax_base_amount')->default(0.00)->comment('The result gotten from the tax calculation');
            $table->foreignId('business_premise_assessment_type_id');
            $table->string('year');
            $table->string('taxpayer_id')->comment('The corporate or individual taxpayer that assessment is to raised against');
            $table->enum('transaction_type',['Registration','Renewal'])->default('Registration')->comment('The requested transaction type');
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
        Schema::dropIfExists('business_premiss_assessment_records');
    }
}
