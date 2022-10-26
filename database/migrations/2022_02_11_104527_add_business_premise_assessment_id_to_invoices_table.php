<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBusinessPremiseAssessmentIdToInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('invoices', function (Blueprint $table) {
            if(!Schema::hasColumn('invoices','business_premise_assessment_id')){
                $table->foreignId('business_premise_assessment_id')->nullable()->constrained('business_premiss_assessments','id');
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
        Schema::table('invoices', function (Blueprint $table) {
            //
            if(Schema::hasColumn('invoices','business_premise_assessment_id')){
                $table->dropColumn('business_premise_assessment_id');
            }
        });
    }
}
