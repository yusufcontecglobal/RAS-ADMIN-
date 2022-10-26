<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMDAAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('m_d_a_assessment_records', function (Blueprint $table) {
            $table->id();
            $table->string('mda_assessment_id');
            $table->double('transaction_amount')->default(0.00)->comment('The amount supplied as input from users');
            $table->double('tax_base_amount')->default(0.00)->comment('The result gotten from the tax calculation');
            $table->foreignId('mda_assessment_type_id');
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
        Schema::dropIfExists('m_d_a_assessment_records');
    }
}
