<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTrnsactionAmountColumnToWhtAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('wht_assessment_records', function (Blueprint $table) {
            if (!Schema::hasColumn('wht_assessment_records', 'transaction_amount')) {
               $table->double('transaction_amount')->default(0.00) ;  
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
        Schema::table('wht_assessment_records', function (Blueprint $table) {
            if (Schema::hasColumn('wht_assessment_records', 'transaction_amount')) {
                $table->dropColumn('transaction_amount');
            }
        });
    }
}
