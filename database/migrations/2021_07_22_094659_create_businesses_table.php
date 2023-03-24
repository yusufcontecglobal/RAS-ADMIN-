<?php

use App\Models\BusinessMobility;
use App\Models\BusinessSize;
use App\Models\BusinessStatus;
use App\Models\BusinessType;
use App\Models\TaxpayerRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBusinessesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('businesses', function (Blueprint $table) {

            $table->id();
            $table->string('business_id')->nullable(false)->unique();
            $table->enum('business_size', BusinessSize::ALL)->nullable()->default('Large');
            $table->string('business_operation')->nullable();
            $table->string('business_name');
            
            $table->string('contact_name')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('business_address');

            $table->enum('business_type', BusinessType::ALL)->default('Formal');
            $table->enum('business_mobility', BusinessMobility::ALL);
            $table->enum('business_status', BusinessStatus::ALL);

            $table->foreignId('taxpayer_role_id')->constrained();
            $table->foreignId('asset_type_id')->constrained();
            $table->foreignId('industry_sector_id')->constrained();
            $table->foreignId('industry_subsector_id')->constrained();
            $table->foreignId('location_id')->constrained();
            $table->foreignId('ward_id')->constrained();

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
        Schema::dropIfExists('businesses');
    }
}
