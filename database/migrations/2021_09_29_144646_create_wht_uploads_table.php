<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWhtUploadsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('wht_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collector_id')->comment('this is referencing either the individuals or corporates table');
            $table->foreignId('contributor_id')->comment('this is referencing either the individuals or corporates table');
            $table->foreignId('collector_business_id')->nullable()->comment('this is referencing the businesses table');
            $table->foreignId('contributor_business_id')->nullable()->comment('this is referencing the businesses table');
            $table->foreignId('wht_payment_type_id');
            $table->date('payment_date');
            $table->enum('computation_type',['disclosed','non-disclosed']);
            $table->double('wht_amount_due')->default(0.0);
            $table->enum('wht_status',['paid','pending',])->default('pending')->comment('Paid: The collector has made payment for this upload. Pending: The collector is yet to make payment');
            $table->string('wht_upload_id');
            $table->foreignId("tax_office_id");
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
        Schema::dropIfExists('wht_uploads');
    }
}
