<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumnsToAllTheAssessmentsRecordsTable extends Migration
{
    public $tables;
    public function __construct()
    {
        $this->tables= [
            "m_d_a_assessment_records",
            "land_use_charge_assessment_records",
            "stamp_duty_assessment_records",
            "wht_assessment_records",
        ];
    }
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
       
        foreach($this->tables as $tab){

            Schema::table($tab, function (Blueprint $table) use ($tab) {
                if(!Schema::hasColumn($tab,"amount_paid")){
                    $table->double("amount_paid")->default(0.00);
                }
                if(!Schema::hasColumn($tab,"balance")){
                    $table->double("balance")->default(0.00);
                }
                if(!Schema::hasColumn($tab,"item_payment_status")){
                    $table->enum("item_payment_status",[1,2,3,4])->default(1)->comment("I is the default value, 2 is for incomplete payment, 3 is for complete payment");
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        foreach($this->tables as $tab){

            Schema::table($tab, function (Blueprint $table) use($tab) {
                if(Schema::hasColumn($tab,"amount_paid")){
                    $table->dropColumn("amount_paid");
                }
                if(Schema::hasColumn($tab,"balance")){
                    $table->dropColumn("balance");
                }
                if(Schema::hasColumn($tab,"item_payment_status")){
                    $table->dropColumn("item_payment_status");
                }
            });
        }
    }
}
