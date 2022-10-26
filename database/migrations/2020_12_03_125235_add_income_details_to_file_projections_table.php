<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIncomeDetailsToFileProjectionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('file_projections', function (Blueprint $table) {
            $table->double('nontaxable_income')->comment('Calculated nontaxable income');
            $table->double('taxable_income')->comment('Calculated taxable income');
            $table->double('tax_due')->comment('Calculated tax due');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('file_projections', function (Blueprint $table) {
            $table->dropColumn('nontaxable_income');
            $table->dropColumn('taxable_income');
            $table->dropColumn('tax_due');
        });
    }
}
