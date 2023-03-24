<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBusinessPremiseDataTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('business_premise_data', function (Blueprint $table) {
            $table->id();
            $table->string('business_type');
            $table->string('business_mobility');
            $table->string('industry_sector');
            $table->string('industry_subsector');
            $table->string('business_size');
            $table->string('business_town_classification');
            $table->string('transaction_type');
            $table->string('transaction_frequency');
            $table->double('transaction_amount')->default(0.00);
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
        Schema::dropIfExists('business_premise_data');
    }
}
