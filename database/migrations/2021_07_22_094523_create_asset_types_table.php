<?php

use App\Models\BusinessMobility;
use App\Models\BusinessSize;
use App\Models\BusinessStatus;
use App\Models\BusinessType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAssetTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('asset_types', function (Blueprint $table) {

            $table->id();
            $table->string('name');
            // 0: inactive, 1: active
            $table->boolean('status')
                    ->default(true)
                    ->comment('0: not active, 1: active');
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
        Schema::dropIfExists('asset_types');
    }
}
