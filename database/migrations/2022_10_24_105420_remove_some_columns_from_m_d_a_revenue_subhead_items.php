<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RemoveSomeColumnsFromMDARevenueSubheadItems extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        
            $conn = Schema::getConnection()->getDoctrineSchemaManager();

            $foreignKeys= array_map(function($key) {
                return $key->getName();
            }, $conn->listTableForeignKeys("m_d_a_revenue_subhead_items"));
    

         $columns = ['tax_base_amount','tax_amount','percentage','computation_id','frequency_id'];

        Schema::table('m_d_a_revenue_subhead_items', function (Blueprint $table) use ($columns,$foreignKeys) {
            // Drop foreign keys
            if(in_array('m_d_a_revenue_subhead_items_computation_id_foreign', $foreignKeys)) $table->dropForeign('m_d_a_revenue_subhead_items_computation_id_foreign');
            if(in_array('m_d_a_revenue_subhead_items_frequency_id_foreign', $foreignKeys)) $table->dropForeign('m_d_a_revenue_subhead_items_frequency_id_foreign');
            // End remove foreign key
            foreach($columns as $col){
                
                if(Schema::hasColumn("m_d_a_revenue_subhead_items",$col)){
                    $table->dropColumn($col);
                }
            }
            if(!Schema::hasColumn("m_d_a_revenue_subhead_items","revenue_type_id")){
                $table->foreignId("revenue_type_id")->default(1)->comment("I is primary id of IGR revenue type");
            }
        });
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
    
    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('m_d_a_revenue_subhead_items', function (Blueprint $table) {
            if(Schema::hasColumn("m_d_a_revenue_subhead_items","revenue_type_id")){
                $table->dropColumn("revenue_type_id");
            }
        });
    }
}
