<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RenameLandLengthToLandmeasurementInLandsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('lands', function (Blueprint $table) {
            if(Schema::hasColumn('lands','land_length')){
              $table->renameColumn('land_length','land_measurement')->rename();
            }
            if(Schema::hasColumn('lands','land_breadth')){
              $table->dropColumn('land_breadth');
            }
            if(!Schema::hasColumn('lands','zone_code_id')){
                $table->foreignId('zone_code_id');
            }
            if(!Schema::hasColumn('lands','land_occupancy_type_id')){
                $table->foreignId('land_occupancy_type_id');
            }
            if(!Schema::hasColumn('lands','land_allocation_type_id')){
                $table->foreignId('land_allocation_type_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('lands', function (Blueprint $table) {
            //
        });
    }
}
