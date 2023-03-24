<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyWhtAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('wht_assessments', function (Blueprint $table) {
            $columns = ['contributor_id','contributor_business_id'];
            foreach($columns as $col){
                if (Schema::hasColumn('wht_assessments',$col)) {
                  $table->dropColumn($col);
                }
            }
            //also change the invoice id column to string and make it nullable
            $table->string('invoice_id')->change();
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
           //don't do anything
        });
    }
}
