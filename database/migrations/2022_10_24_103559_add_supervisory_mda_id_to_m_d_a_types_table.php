<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSupervisoryMdaIdToMDATypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('m_d_a_types', function (Blueprint $table) {
            if(!Schema::hasColumn("m_d_a_types","supervisory_mda_id")){
                $table->foreignId("supervisory_mda_id")->default(1)->comment("Product people said 1 should be the default");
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
        Schema::table('m_d_a_types', function (Blueprint $table) {
            if(Schema::hasColumn("m_d_a_types","supervisory_mda_id")){
                $table->dropColumn("supervisory_mda_id");
            }
            //
        });
    }
}
