<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaxpayerIdToWhtAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('wht_assessments', function (Blueprint $table) {
            $table->string('collector_taxpayer_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('wht_assessments', function (Blueprint $table) {
    
        if (Schema::hasColumn('wht_assessments', "collector_taxpayer_id")) {
            $table->dropColumn("collector_taxpayer_id");
        }
        });
    }
}
