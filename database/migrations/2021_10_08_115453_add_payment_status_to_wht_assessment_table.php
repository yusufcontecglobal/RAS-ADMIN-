<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPaymentStatusToWhtAssessmentTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('wht_assessments', function (Blueprint $table) {
            $table->integer('payment_status')->default(0)->comment('0: Not paid, 1: Paid');
            // change the status column data to tinyint
            $table->integer('status')->default(0)->comment('0: Default, 1: Appealed')->change();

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
            if (Schema::hasColumn('wht_assessments', 'payment_status')) {
                $table->dropColumn('payment_status');
            }
        });
    }
}
