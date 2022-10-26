<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RemoveContributorIdColumnFromWhtAssessmentUpdatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('wht_assessment_updates', function (Blueprint $table) {
            $columns = ['invoice_id','contributor_id','contributor_business_id','wht_objection_file','wht_objection_description','wht_objection_reason'];
            foreach($columns as $col){
                if (Schema::hasColumn('wht_assessment_updates', $col)) {
                    $table->dropColumn($col);
                }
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
        Schema::table('wht_assessment_updates', function (Blueprint $table) {
            //
        });
    }
}
