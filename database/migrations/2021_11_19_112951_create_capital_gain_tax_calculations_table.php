<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCapitalGainTaxCalculationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('capital_gain_tax_calculations', function (Blueprint $table) {
            $table->id();
            $table->double('tax_percentage')->default(10)->comment('this is to calculate tax percentage for capital gain assessment generation');
            $table->string("name");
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
        Schema::dropIfExists('capital_gain_tax_calculations');
    }
}
