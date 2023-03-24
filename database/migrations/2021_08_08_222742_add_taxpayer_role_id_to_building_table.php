<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaxpayerRoleIdToBuildingTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('buildings', function (Blueprint $table) {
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
        Schema::table('buildings', function (Blueprint $table) {
            if(Schema::hasColumn('buildings','taxpayer_role_id')){
                $table->dropForeign(['taxpayer_role_id']);
                $table->dropColumn('taxpayer_role_id');
            }
        });
    }
}
