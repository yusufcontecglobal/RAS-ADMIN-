<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTaxCalculatorsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tax_calculators', function (Blueprint $table) {
            $table->id();

            $table->integer('rule_step')->unique();
            $table->integer('next_rule_step')->nullable();
            $table->enum('operator', [
                '>',
                '<',
                '>=',
                '<=',
                '=',
            ]);

            $table->double('operand')->comment('amount to check input value against it');
            $table->double('amount')->nullable()->comment('the actual amount to multiply. Input value is used when this is null');
            $table->double('multiplication_factor')->comment('factor for multiplying the amount');
            
            $table->boolean('exit');
            $table->enum('tax_type', ['paye']);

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
        Schema::dropIfExists('tax_calculators');
    }
}
