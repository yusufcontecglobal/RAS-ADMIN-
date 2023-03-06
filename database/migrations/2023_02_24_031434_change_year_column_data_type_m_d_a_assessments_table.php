<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeYearColumnDataTypeMDAAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('m_d_a_assessments', function (Blueprint $table) {
            if(Schema::hasColumn("m_d_a_assessments","year")){
                $table->string('year')->nullable()->change();
            }
            
        });

        Schema::table('m_d_a_assessment_records', function (Blueprint $table) {
            
            if(!Schema::hasColumn("m_d_a_assessment_records","item_to_mda_mapping_id")){
                $table->foreignId('item_to_mda_mapping_id')->nullable();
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
         Schema::table('m_d_a_assessment_records', function (Blueprint $table) {
            
            if(Schema::hasColumn("m_d_a_assessment_records","item_to_mda_mapping_id")){
                $table->dropColumn('item_to_mda_mapping_id');
            }
        });
    }
}
