<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCapitalGainAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('capital_gain_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by_app_id');
            $table->foreignId('tax_office_id');
            $table->string('generated_from')->comment("whether from the admin or self portal");
            $table->double('transaction_amount')->default(0.00)->comment("This is the amount entered by the taxpayer");
            $table->double('amount_to_pay_as_tax')->default(0.00)->comment("The amount deducted fromthe transaction amount above");
            $table->double('amount_paid')->default(0.00);
            $table->double('balance')->default(0.00);
            $table->double('capital_gain_assessment_id')->comment('This column is auto generated from the code');
            $table->integer('payment_status')->default(0)->comment('0: Not paid, 1: Paid');
            // change the status column data to tinyint
            $table->integer('status')->default(0)->comment('0: Default, 1: Appealed');
            $table->string('taxpayer_type_id');
            $table->foreignId('taxpayer_primary_id');
            $table->string('taxpayer_id');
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
        Schema::dropIfExists('capital_gain_assessments');
    }
}
