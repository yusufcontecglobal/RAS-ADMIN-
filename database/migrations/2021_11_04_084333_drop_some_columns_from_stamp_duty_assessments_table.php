<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropSomeColumnsFromStampDutyAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('stamp_duty_assessments', function (Blueprint $table) {
            if (Schema::hasColumn('stamp_duty_assessments', 'taxpayer_type')) {
                $table->dropColumn('taxpayer_type');//This will be referencing the taxpayer types table
            }
            if (Schema::hasColumn('stamp_duty_assessments', 'taxpayer_name')) {
                $table->dropColumn('taxpayer_name');//we will be using the taxpayers table(Individuals and Corporat)
            }
            if (!Schema::hasColumn('stamp_duty_assessments', 'taxpayer_type_id')) {
                $table->foreignId('taxpayer_type_id')->after('transaction_details');  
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
        Schema::table('stamp_duty_assessments', function (Blueprint $table) {
            if (Schema::hasColumn('stamp_duty_assessments', 'taxpayer_type_id')) {
                $table->dropColumn('taxpayer_type_id');
            }
        });
    }
}
