<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddNewFieldsToWhtAssessmentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('wht_assessment_records', function (Blueprint $table) { 
             $table->string('computation_type');
             $table->string('payment_type');
             $table->date('payment_date');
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
            $columns =['computation_type','payment_type','payment_date'];
            foreach($columns as $col){
                if (Schema::hasColumn('wht_assessment_records', $col)) {
                    $table->dropColumn($col);
                }
            }
       });
    }
}
