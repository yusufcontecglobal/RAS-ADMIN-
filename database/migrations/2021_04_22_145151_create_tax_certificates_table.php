<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTaxCertificatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tax_certificates', function (Blueprint $table) {
            $table->id();
            $table->string('taxpayer_id');
            $table->string('taxpayer_name');
            $table->string('taxpayer_address');
            $table->double('taxable_income')->default(0);
            $table->double('amount_paid')->default(0);
            $table->string('taxpayer_type');
            $table->string('tin')->nullable();
            $table->string('tax_office_name');
            $table->string('tcc_number');
            $table->date('tax_date');
            $table->boolean('issued')->default(false)->comment('0: No, default, 1: yes');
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
        Schema::dropIfExists('tax_certificates');
    }
}
