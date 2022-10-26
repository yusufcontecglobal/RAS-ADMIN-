<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('payment_records', function (Blueprint $table) {
            $table->id();
            
            $table->double("amount_paid")->default(0.00);
            
            $table->string("assessment_id")->comment("The main assessment that contains the item")->nullable();
           
            $table->string("invoice_id");
            
            $table->foreignId("assessment_item_id")->comment("primary id of the assessment item that the payment was made for");
            
            $table->string("payment_reference")->nullable();
            
            $table->foreignId("payment_id")->nullable();
            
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
        Schema::dropIfExists('payment_records');
    }
}
