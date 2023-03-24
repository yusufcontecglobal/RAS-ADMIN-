<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPaymentStatusToDirectAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('direct_assessments', function (Blueprint $table) {
            $table->integer('payment_status')->default(0)->comment('0: Not paid, 1: Paid,');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('direct_assessments', function (Blueprint $table) {
            $table->dropColumn('payment_status');
        });
    }
}
