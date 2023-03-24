<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCollectorAndContributorTaxpayerIdToWhtAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('wht_assessment_records', function (Blueprint $table) {
            $table->string('collector_taxpayer_id');
            $table->string('contributor_taxpayer_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('wht_assessment_records', function (Blueprint $table) {
            if (Schema::hasColumn('wht_assessment_records', 'collector_taxpayer_id')) {
                $table->dropColumn('collector_taxpayer_id');
            }
            if (Schema::hasColumn('wht_assessment_records', 'contributor_taxpayer_id')) {
                $table->dropColumn('contributor_taxpayer_id');
            }
        });
    }
}
