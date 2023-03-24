<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaxpayerNameCcolumnToStampDutyAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('stamp_duty_assessments', function (Blueprint $table) {
            $table->string('taxpayer_name')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('stamp_duty_assessments', function (Blueprint $table) {
            if (Schema::hasColumn('stamp_duty_assessments', 'taxpayer_name')) {
                $table->dropColumn('taxpayer_name');
            }
        });
    }
}
