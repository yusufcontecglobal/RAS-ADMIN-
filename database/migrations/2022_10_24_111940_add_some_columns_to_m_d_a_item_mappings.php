<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSomeColumnsToMDAItemMappings extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        Schema::table('m_d_a_item_mappings', function (Blueprint $table) {
            if(!Schema::hasColumn("m_d_a_item_mappings","tax_base_amount")){
                $table->double("tax_base_amount")->default(0.00);
            }
            
            if(!Schema::hasColumn("m_d_a_item_mappings","tax_amount")){
                $table->double("tax_amount")->default(0.00);
            }

            if(!Schema::hasColumn("m_d_a_item_mappings","percentage")){
                $table->string("percentage")->default(0);
            }

            if(!Schema::hasColumn("m_d_a_item_mappings","computation_id")){
                $table->foreignId("computation_id")->default(1);
            }

            if(!Schema::hasColumn("m_d_a_item_mappings","frequency_id")){
                $table->foreignId("frequency_id")->default(1);
            }

            if(!Schema::hasColumn("m_d_a_item_mappings","revenue_type_id")){
                $table->foreignId("revenue_type_id")->default(1);
            }

            if(!Schema::hasColumn("m_d_a_item_mappings","status")){
                $table->enum("status",["active","inactive"])->default("active");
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
        $columns =         ['tax_base_amount','tax_amount','percentage','computation_id','frequency_id', "revenue_type_id","status"];
        Schema::table('m_d_a_item_mappings', function (Blueprint $table) use ($columns) {
    
            foreach($columns as $col){
                if(Schema::hasColumn("m_d_a_item_mappings",$col)){
                    $table->dropColumn($col);
                }
            }
        });
    }
}

