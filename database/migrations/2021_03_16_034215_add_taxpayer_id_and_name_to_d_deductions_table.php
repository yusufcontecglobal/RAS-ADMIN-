<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaxpayerIdAndNameToDDeductionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_deductions', function (Blueprint $table) {
            $table->string('taxpayer_id')->after('capital_allowance');
            $table->string('taxpayer_name')->after('taxpayer_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('d_deductions', function (Blueprint $table) {
            $table->dropColumn('taxpayer_id');
            $table->dropColumn('taxpayer_name');
        });
    }
}
