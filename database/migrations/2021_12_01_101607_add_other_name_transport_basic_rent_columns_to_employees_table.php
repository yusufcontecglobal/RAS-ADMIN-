<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOtherNameTransportBasicRentColumnsToEmployeesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('employees', function (Blueprint $table) {
            $columnsToRemove = ['tax_year','tax_month'];
            foreach($columnsToRemove as $col){
                if (Schema::hasColumn('employees', $col)) {
                    $table->dropColumn($col);
                }
            }
            $columnsToAdd =['other_name','rent','transport','basic'];
           foreach($columnsToAdd as $col){
               if (!Schema::hasColumn('employees', $col)) {
                   if($col == 'rent' || $col=='transport' || $col == "basic"){
                       $table->double($col)->default(0.00)->comment('at this time, this table was restructured')->after('pension')->nullable();
                   }else{
                       $table->string($col)->after('last_name')->comment('at this time, this table was restructured')->nullable();
                   }
               }
           }
           $collumnToMakeNull = ['bvn','nin','tin'];
           foreach($collumnToMakeNull as $nullCols){
              if (Schema::hasColumn('employees', $nullCols)) {
                  $table->string($nullCols)->nullable()->change();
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
        Schema::table('employees', function (Blueprint $table) {
            $columnsToRevise = ['tax_year','tax_month'];
            foreach($columnsToRevise as $col){
                if (!Schema::hasColumn('employees', $col)) {
                    $table->date($col);
                }
            }
            $columnsToRevise2 =['other_name','rent','transport','basic'];
           foreach($columnsToRevise2 as $col){
               if (Schema::hasColumn('employees', $col)) {
                   $table->dropColumn($col);
               }
           }
        });
    }
}
