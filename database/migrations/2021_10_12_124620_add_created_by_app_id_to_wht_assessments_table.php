<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCreatedByAppIdToWhtAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('wht_assessments', function (Blueprint $table) {
            $table->foreignId('created_by_app_id');
        });
       
        Schema::table('wht_assessment_appeals', function (Blueprint $table) {
            $table->foreignId('created_by_app_id');
        });
       
        Schema::table('wht_assessment_updates', function (Blueprint $table) {
            $table->foreignId('created_by_app_id');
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
            if (Schema::hasColumn('wht_assessments', 'created_by_app_id')) {
                $table->dropColumn('created_by_app_id');
            }
        });
        Schema::table('wht_assessment_appeals', function (Blueprint $table) {
            if (Schema::hasColumn('wht_assessment_appeals', 'created_by_app_id')) {
                $table->dropColumn('created_by_app_id');
            }
        });
        Schema::table('wht_assessment_updates', function (Blueprint $table) {
            if (Schema::hasColumn('wht_assessment_updates', 'created_by_app_id')) {
                $table->dropColumn('created_by_app_id');
            }
        });
    }
}
