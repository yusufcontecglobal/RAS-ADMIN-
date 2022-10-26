<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDARecordsNewTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_a_records_new', function (Blueprint $table) {

            $table->id();
            $table->string('taxpayer_id');

            // income
            $table->double('trade_business_income')->default(0);
            $table->double('other_income')->default(0);
            $table->double('terminal_bonus')->default(0);
            $table->double('profit_sharing')->default(0);

            $table->double('employment')->default(0);
            $table->double('director_fees')->default(0);
            $table->double('contract')->default(0);
            $table->double('commission')->default(0);

            $table->double('consultancy_fee')->default(0);
            $table->double('benefit_of_kind')->default(0);
            $table->double('allowance')->default(0);

            // $table->double('dividend')->default(0);
            $table->double('rent')->default(0);
            $table->double('interest')->default(0);
            $table->double('balancing_charge')->default(0);
            $table->double('royalty')->default(0);

            // deductions
            $table->double('gratuities')->default(0);
            $table->double('other_deductions')->default(0);
            $table->double('bonus')->default(0);

            $table->double('losses')->default(0);
            $table->double('capital_allowance')->default(0);
            $table->double('balancing_allowance')->default(0);

            // reliefs
            $table->double('consolidated_allowance')->default(0);
            $table->double('nhis')->default(0);
            $table->double('life_assurance')->default(0);
            // $table->double('personal_allowance')->default(0);

            // $table->double('pra')->default(0);
            $table->double('nhf')->default(0);
            $table->double('nps')->default(0);
            // $table->double('ordinary_share')->default(0);

            // 
            $table->unsignedBigInteger('direct_assessment_id');
            $table->foreign('direct_assessment_id')
                    ->references('id')
                    ->on('direct_assessments');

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
        Schema::dropIfExists('d_a_records');
    }
}
