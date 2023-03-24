<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaxpayerRoleIdToAssetTaxpayerTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('asset_taxpayer', function (Blueprint $table) {
            $table->dropForeign(['asset_taxpayer_relation_id']);
            $table->dropColumn('asset_taxpayer_relation_id');
            $table->foreignId('taxpayer_role_id')->nullable()->constrained();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('asset_taxpayer', function (Blueprint $table) {
            $table->foreignId('asset_taxpayer_relation_id')->nullable()->constrained();
            $table->dropForeign(['taxpayer_role_id']);
            $table->dropColumn('taxpayer_role_id');
        });
    }
}
