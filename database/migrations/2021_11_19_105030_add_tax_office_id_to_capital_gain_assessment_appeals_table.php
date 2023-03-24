<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaxOfficeIdToCapitalGainAssessmentAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('capital_gain_assessment_appeals', function (Blueprint $table) {
            $table->foreignId("tax_office_id");
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('capital_gain_assessment_appeals', function (Blueprint $table) {
            if (Schema::hasColumn('capital_gain_assessment_appeals', 'tax_office_id')) {
                $table->dropColumn("tax_office_id");
            }
        });
    }
}
