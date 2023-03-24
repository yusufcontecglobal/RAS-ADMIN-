<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAssetTaxpayerTable extends Migration
{
    /**
     * 
     * Stores relationships for taxpayers and assets
     * 
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('asset_taxpayer', function (Blueprint $table) {
            $table->id();
            
            // asset types
            $table->foreignId('business_id')->nullable()->constrained();
            $table->foreignId('land_id')->nullable()->constrained();
            $table->foreignId('vehicles_id')->nullable()->constrained();
            $table->foreignId('building_id')->nullable()->constrained();

            // taxpayer types
            $table->foreignId('corporate_id')->nullable()->constrained();
            $table->foreignId('individual_id')->nullable()->constrained();

            // asset-taxpayer relationship type
            $table->foreignId('asset_taxpayer_relation_id')->constrained();
            $table->foreignId('tax_office_id')->constrained();
            $table->foreignId('application_id')->comment('From where this was created. See applications table.')->constrained();

            // other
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
        Schema::dropIfExists('asset_taxpayers');
    }
}
