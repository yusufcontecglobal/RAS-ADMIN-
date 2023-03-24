<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDDeductionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_deductions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('individual_id')->unique();

            // Other deductions
            $table->double('gratuities')->default(0);
            $table->double('bonus')->default(0);
            $table->double('other_deductions')->default(0);


            // Adjustment
            $table->double('losses')->default(0);
            $table->double('balancing_allowance')->default(0);
            $table->double('capital_allowance')->default(0);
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
        Schema::dropIfExists('d_deductions');
    }
}
