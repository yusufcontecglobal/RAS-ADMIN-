<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDIncomesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_incomes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('individual_id');

            // Earned Income
            $table->double('trade_business_income')->default(0);
            $table->double('employment_income')->default(0);
            $table->double('consultancy_fee')->default(0);
            $table->double('other_income')->default(0);
            $table->double('director_fee')->default(0);
            $table->double('benefit_in_kind')->default(0);
            $table->double('terminal_bonus')->default(0);
            $table->double('contract')->default(0);
            $table->double('allowance')->default(0);
            $table->double('profit_sharing')->default(0);
            $table->double('commission')->default(0);
            $table->year('year')->comment("The decleration year");
            // Unearned Income
             $table->double('dividend')->default(0);
            $table->double('interest')->default(0);
            $table->double('royalty')->default(0);
            $table->double('rent')->default(0);
            $table->double('balancing_charge')->default(0);
            $table->timestamps();


            $table->foreign('individual_id')->references('id')->on('individuals')->onDelete('CASCADE');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('d_incomes');
    }
}
