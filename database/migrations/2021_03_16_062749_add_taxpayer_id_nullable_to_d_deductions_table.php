<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaxpayerIdNullableToDDeductionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_deductions', function (Blueprint $table) {
            $table->string('taxpayer_id')->nullable()->change();
            $table->string('taxpayer_name')->nullable()->change();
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
            //
        });
    }
}
