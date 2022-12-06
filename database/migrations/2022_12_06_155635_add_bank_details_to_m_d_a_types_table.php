<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBankDetailsToMDATypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('m_d_a_types', function (Blueprint $table) {
            $cols = ['bank_name','account_number',"account_name"];
            foreach($cols as $col){
                if(!Schema::hasColumn("m_d_a_types",$col)){
                    $table->string($col)->nullable();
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
        Schema::table('m_d_a_types', function (Blueprint $table) {
            $cols = ['bank_name','account_number',"account_name"];
            foreach($cols as $col){
                if(Schema::hasColumn("m_d_a_types",$col)){
                    $table->dropColumn($col);
                }
            }
        });
    }
}
