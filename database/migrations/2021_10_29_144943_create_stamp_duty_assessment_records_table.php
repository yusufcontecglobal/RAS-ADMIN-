<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStampDutyAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('stamp_duty_assessment_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stamp_duty_instrument_type_id');
            $table->string('stamp_duty_assessment_id');
            $table->string('extra_copies')->default(0)->nullable();
            $table->double('tax_due')->default(0.00);
            $table->double('tax_base_amount')->default(0.00);
            $table->string('instrument_type');
            $table->string('rate_type');
            $table->string('rate');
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
        Schema::dropIfExists('stamp_duty_assessment_records');
    }
}
