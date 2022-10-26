<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropColsInMonthlyAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('monthly_assessment_records', function (Blueprint $table) {
            $table->dropColumn('nhis');
            $table->dropColumn('nhf');
            $table->dropColumn('pension');
            $table->dropColumn('cra');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('monthly_assessment_records', function (Blueprint $table) {
            $table->double('nhis')->default(0);
            $table->double('nhf')->default(0);
            $table->double('pension')->default(0);
            $table->double('cra')->default(0);
        });
    }
}
