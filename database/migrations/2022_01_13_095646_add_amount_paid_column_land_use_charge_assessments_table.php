<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAmountPaidColumnLandUseChargeAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('land_use_charge_assessments', function (Blueprint $table) {
            if(!Schema::hasColumn('land_use_charge_assessments','amount_paid')){
                $table->double('amount_paid')->default(0.00);
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('land_use_charge_assessments', function (Blueprint $table) {
            //
            if(Schema::hasColumn('land_use_charge_assessments','amount_paid')){
                $table->dropColumn('amount_paid');
            }
        });
    }
}
