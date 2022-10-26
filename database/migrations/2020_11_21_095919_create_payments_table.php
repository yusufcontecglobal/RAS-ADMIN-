<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->string('payment_ref')->unique();
            $table->timestamp('payment_date');
            $table->string('bank_code')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_branch')->nullable();

            $table->double('amount_paid');

            $table->timestamp('transaction_date');
            $table->string('transaction_ref')->nullable();
            $table->string('channel')->nullable();

            $table->string('payment_provider');

            $table->string('response_code')->nullable();
            $table->string('response_message')->nullable();
            $table->string('request_reference')->nullable();
            $table->boolean('is_reversal')->default(false);
            
            $table->unsignedBigInteger('invoice_id');
            $table->foreign('invoice_id')
                    ->references('id')
                    ->on('invoices')
                    ->onDelete('CASCADE');

            $table->unsignedBigInteger('corporate_id')->nullable();
            $table->foreign('corporate_id')
                    ->references('id')
                    ->on('corporates')
                    ->onDelete('SET NULL');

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
        Schema::dropIfExists('payments');
    }
}
