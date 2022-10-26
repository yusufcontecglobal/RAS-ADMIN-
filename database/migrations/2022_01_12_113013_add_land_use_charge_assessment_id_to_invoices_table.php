<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLandUseChargeAssessmentIdToInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('invoices', function (Blueprint $table) {
            if(!Schema::hasColumn('invoices','land_use_charge_assessment_id')){
                $table->foreignId('land_use_charge_assessment_id');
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
        Schema::table('invoices', function (Blueprint $table) {
            if(Schema::hasColumn('invoices','land_use_charge_assessment_id')){
                $table->dropColumn('land_use_charge_assessment_id');
            }
        });
    }
}
