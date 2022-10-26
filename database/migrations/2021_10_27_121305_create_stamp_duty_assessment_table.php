<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStampDutyAssessmentTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('stamp_duty_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stamp_duty_instrument_type_id');
            $table->foreignId('created_by_app_id');
            $table->string('generated_from')->comment("whether from the admin or self portal");
            $table->string('extra_copies')->nullable();
            $table->double('transaction_amount')->default(0.00);
            $table->double('amount_paid')->default(0.00);
            $table->double('balance')->default(0.00);
            $table->double('stamp_duty_assessment_id')->comment('This column is auto generated from the code');
            $table->integer('payment_status')->default(0)->comment('0: Not paid, 1: Paid');
            // change the status column data to tinyint
            $table->integer('status')->default(0)->comment('0: Default, 1: Appealed');
            $table->string('taxpayer_type');
            $table->foreignId('taxpayer_primary_id');
            $table->string('taxpayer_id');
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
        Schema::dropIfExists('stamp_duty_assessment');
    }
}
