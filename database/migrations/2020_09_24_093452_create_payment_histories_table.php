<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentHistoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('payment_histories', function (Blueprint $table) {
            $table->id();
            $table->string('payment_type')->comment('Whether payment is done via card or otherwise');
            $table->string('payment_description')->comment('Narration of what payment is meant for');
            $table->double('amount');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('corporate_id');
            $table->integer('reference_id')->unique()->comment('reference id generated uniquely for each transaction');
            $table->enum('status', ['0', '1', '2'])->comment('0: failed transaction, 1: pending transaction, 2: successful transaction');

            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('corporate_id')->references('id')->on('corporates')->onDelete('CASCADE');
            $table->foreign('employee_id')->references('id')->on('employees');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('payment_histories');
    }
}
