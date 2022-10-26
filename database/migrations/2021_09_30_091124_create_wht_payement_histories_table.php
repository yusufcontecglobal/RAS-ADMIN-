<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWhtPayementHistoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('wht_payement_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collector_id')->comment('this is referencing either the individuals or corporates table');
            $table->foreignId('contributor_id')->comment('this is referencing either the individuals or corporates table');
            $table->foreignId('collector_business_id')->nullable()->comment('this is referencing the businesses table');
            $table->foreignId('contributor_business_id')->nullable()->comment('this is referencing the businesses table');
            $table->date('wht_payment_date');
            $table->string('wht_payment_channel');
            $table->double('wht_amount');
            $table->string('invoice_id');
            $table->string('wht_assessment_id');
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
        Schema::dropIfExists('wht_payement_histories');
    }
}
