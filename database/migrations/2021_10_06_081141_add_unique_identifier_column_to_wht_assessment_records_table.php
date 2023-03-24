<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddUniqueIdentifierColumnToWhtAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('wht_assessment_records', function (Blueprint $table) {
            $table->string('wht_unique_identifier')->nullable()->after('balance');
        });
        Schema::table('wht_assessments', function (Blueprint $table) {
            $table->string('wht_assessment_unique_id')->nullable()->after('tax_office_id');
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
            if (Schema::hasColumn('wht_assessment_records', 'wht_unique_identifier')) {
                $table->dropColumn('wht_unique_identifier');
            }
        });
        Schema::table('wht_assessments', function (Blueprint $table) {
            if (Schema::hasColumn('wht_assessments', 'wht_assessment_unique_id')) {
                $table->dropColumn('wht_assessment_unique_id');
            }
        });
    }
}
