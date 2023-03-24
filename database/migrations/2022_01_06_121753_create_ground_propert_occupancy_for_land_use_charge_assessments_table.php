<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateGroundPropertOccupancyForLandUseChargeAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ground_propert_occupancy_for_land_use_charge_assessments', function (Blueprint $table) {
            $table->id();
            $table->string('assessment_type');
            $table->string('zone_code');
            $table->string('land_purpose');
            $table->string('allocation_type');
            $table->string('occupancy_type')->nullable();
            $table->string('land_details_concatenation')->nullable();
            $table->string('state_allocation_rate');
            $table->string('purpose_rate');
            $table->string('zone_rate');
            $table->string('occupancy_rate');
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
        Schema::dropIfExists('ground_propert_occupancy_for_land_use_charge_assessments');
    }
}
