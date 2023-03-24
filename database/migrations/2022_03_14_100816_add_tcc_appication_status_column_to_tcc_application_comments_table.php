<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTccAppicationStatusColumnToTccApplicationCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('t_c_c_application_comments', function (Blueprint $table) {
            if(!Schema::hasColumn('t_c_c_application_comments','tcc_application_status')){
                $table->enum('tcc_application_status',['approved','with_head_of_station','with_executive_chairman','declined','with_executive_director','with_tax_officer']);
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
        Schema::table('t_c_c_application_comments', function (Blueprint $table) {
            if(Schema::hasColumn('t_c_c_application_comments','tcc_application_status')){
                $table->dropColumn('tcc_application_status');
            }
            //
        });
    }
}
