<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTccApplicationTaxRecordDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tcc_application_tax_record_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tcc_application_tax_record_id');
            $table->string('business_id');
            $table->double('total_income')->default(0.00);
            $table->double('total_tax_due')->default(0.00);
            $table->double('total_tax_paid')->default(0.00);
            $table->string('taxpayer_id');
            $table->year('tax_year');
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
        Schema::dropIfExists('tcc_application_tax_record_details');
    }
}
