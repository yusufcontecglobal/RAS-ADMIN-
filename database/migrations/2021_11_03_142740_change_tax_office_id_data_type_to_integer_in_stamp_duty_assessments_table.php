<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeTaxOfficeIdDataTypeToIntegerInStampDutyAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('stamp_duty_assessments', function (Blueprint $table) {
            $table->foreignId('tax_office_id')->change();//Migration error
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
            if (Schema::hasColumn('stamp_duty_assessments', 'tax_office_id')) {
              $table->string('tax_office_id')->change();//incase of a rollback   
            }
        });
    }
}
