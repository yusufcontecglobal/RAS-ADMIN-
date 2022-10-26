<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMDAAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('m_d_a_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_office_id');
            $table->foreignId('created_by_app_id');
            $table->foreignId('business_id')->comment('ID of the business that asessment is to generated for');
            $table->string('taxpayer_id')->comment('taxpayer_id of the business owner');
            $table->string('mda_assessment_id');
            $table->string('generated_from')->comment('Either Admin or Self Portal');
            $table->double('amount_to_pay_as_tax')->default(0.00)->comment('sumation of the calculated tax from the various assessment');
            $table->double('balance')->default(0.00);
            $table->double('transaction_amount')->default(0.00)->comment('sumation of input amount');
            $table->integer('payment_status')->comment('0:not paid, 1:paid')->default(0);
            $table->integer('status')->comment('0:Deault, 1:Appealed')->default(0);
            $table->date('year');
            $table->date('date_generated');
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
        Schema::dropIfExists('m_d_a_assessments');
    }
}
