<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBuildingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->string('building_id')->unique();
            $table->string('building_name')->nullable();
            $table->string('house_number');
            $table->string('street_name');
            $table->string('off_street_name')->nullable();
            $table->string('asset_type')->default('building');
            $table->string('latitude');
            $table->string('longitude');
            $table->enum('building_status',['active','inactive'])->default('active');
            $table->foreignId('location_id')->constrained();
            $table->foreignId('ward_id')->constrained();
            $table->foreignId('building_completion_id')->constrained();
            $table->foreignId('building_purpose_id')->constrained();
            $table->foreignId('building_occupancy_id')->constrained();
            $table->foreignId('building_ownership_id')->constrained();
            $table->foreignId('building_type_id')->constrained();
            $table->unsignedBigInteger('created_by_app_id')
            ->comment('Which application id created this');
            $table->foreign('created_by_app_id')
            ->references('id')
            ->on('applications');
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
        Schema::dropIfExists('buildings');
    }
}
