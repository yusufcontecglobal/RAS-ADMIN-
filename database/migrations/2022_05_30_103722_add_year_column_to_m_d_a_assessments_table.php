<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddYearColumnToMDAAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('m_d_a_assessments', function (Blueprint $table) {
            if(!Schema::hasColumn('m_d_a_assessments','year')){
                $table->date('year');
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
        Schema::table('m_d_a_assessments', function (Blueprint $table) {
            if(Schema::hasColumn('m_d_a_assessments','year')){
                $table->dropColumn('year');
            }
        });
    }
}
