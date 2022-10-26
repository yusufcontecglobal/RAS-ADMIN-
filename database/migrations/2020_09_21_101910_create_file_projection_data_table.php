<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFileProjectionDataTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('file_projection_data', function (Blueprint $table) {
            $table->id();
            $table->string('projection_id');
            $table->unsignedBigInteger('corporate_id')->comment('Referencing corporates table');
            $table->unsignedBigInteger('employee_id')->comment('Referencing employees table');
            $table->year('projection_year')->comment('Year which projection is made for');
            $table->string('month')->comment('Month which projection is made for');

            // calculated
            $table->double('nontaxable_income')->comment('Calculated nontaxable income');
            $table->double('taxable_income')->comment('Calculated taxable income');
            $table->double('tax_due')->comment('Calculated tax due');
            $table->timestamps();

            $table->foreign('corporate_id')->references('id')->on('corporates')->onDelete('CASCADE');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('CASCADE');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('file_projection_data');
    }
}
