<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddInstrumentCountCcolumnToStamDutyAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('stamp_duty_assessments', function (Blueprint $table) {
            $table->string('instrument_count')->after('taxpayer_id');
            $table->string('tax_office_id')->after('instrument_count');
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
            if (Schema::hasColumn('stamp_duty_assessments', 'instrument_count')) {
                $table->dropColumn('instrument_count');
            }
            if (Schema::hasColumn('stamp_duty_assessments', 'tax_office_id')) {
                $table->dropColumn('tax_office_id');
            }
        });
    }
}
