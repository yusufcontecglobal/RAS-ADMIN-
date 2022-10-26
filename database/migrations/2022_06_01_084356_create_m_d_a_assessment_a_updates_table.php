<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMDAAssessmentAUpdatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('m_d_a_assessment_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_office_id');
            $table->foreignId('created_by_app_id');
            $table->string('taxpayer_id');
            $table->foreignId('mda_assessment_id');
            $table->date('mda_objection_date')->nullable();
            $table->double('mda_assessment_amount')->default(0.00);
            $table->double('mda_objection_amount')->default(0.00);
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
        Schema::dropIfExists('m_d_a_assessment_updates');
    }
}
