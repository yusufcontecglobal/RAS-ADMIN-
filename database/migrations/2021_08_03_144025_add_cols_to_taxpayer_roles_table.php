<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColsToTaxpayerRolesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('taxpayer_roles', function (Blueprint $table) {
            $table->foreignId('taxpayer_type_id')->nullable()->constrained();
            $table->foreignId('asset_type_id')->nullable()->constrained();
            $table->string('assigned_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('taxpayer_roles', function (Blueprint $table) {
            $table->dropColumn('taxpayer_type_id');
            $table->dropColumn('asset_type_id');
            $table->dropColumn('assigned_id');
        });
    }
}
