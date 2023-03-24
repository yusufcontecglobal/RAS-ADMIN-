<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeStampDutyIdInStampDutyAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('stamp_duty_assessments', function (Blueprint $table) {
            if (Schema::hasColumn('stamp_duty_assessments', 'tax_base_amount')) {
                $table->dropColumn('tax_base_amount');//this column is not required
            }
            $table->string('stamp_duty_instrument_type_id')->change()->comment('This column can not be an integer because it is expecting array of records');
            $table->string('stamp_duty_assessment_id')->change();
            
            $table->text('transaction_details')->after('taxpayer_id')->comment('This column contains all the transaction information as key value pairs');
            $table->date('date_generated')->after('transaction_details');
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
          if (Schema::hasColumn('stamp_duty_assessments', 'transaction_details')) {
              $table->dropColumn('transaction_details');
          }
          if (Schema::hasColumn('stamp_duty_assessments', 'date_generated')) {
              $table->dropColumn('date_generated');
          }
        });
    }
}
