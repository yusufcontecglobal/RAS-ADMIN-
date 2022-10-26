<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColsToAssetTaxpayerTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('asset_taxpayer', function (Blueprint $table) {
            if(!Schema::hasColumn('asset_taxpayer','land_id')){
            $table->foreignId('land_id')->nullable()->after('business_id')->constrained();
            }
            if(!Schema::hasColumn('asset_taxpayer','building_id')){

                $table->foreignId('building_id')->nullable()->after('business_id')->constrained();
            }
            if(!Schema::hasColumn('asset_taxpayer','vehicle_id')){

                $table->foreignId('vehicle_id')->nullable()->after('business_id')->constrained();
            }
        });
    }

// Block of Flats
// Block of Shops
// Bungalow
// Duplex
// High Rise Building
// Single Office Building
// Unknown


    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('asset_taxpayer', function (Blueprint $table) {
            $table->dropColumn('land_id');
            $table->dropColumn('building_id');
            $table->dropColumn('vehicle_id');
        });
    }
}
