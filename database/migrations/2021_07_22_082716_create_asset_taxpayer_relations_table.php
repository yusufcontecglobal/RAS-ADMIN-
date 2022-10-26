<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAssetTaxpayerRelationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('asset_taxpayer_relations', function (Blueprint $table) {
            $table->id();
            $table->string('taxpayer_type');
            $table->string('asset_type_name');
            $table->string('role_name');
            $table->string('assigned_id');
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
        Schema::dropIfExists('asset_taxpayer_relations');
    }
}
