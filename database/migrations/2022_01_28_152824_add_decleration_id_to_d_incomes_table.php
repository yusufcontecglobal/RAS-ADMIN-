<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDeclerationIdToDIncomesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_incomes', function (Blueprint $table) {
            Schema::table('d_incomes', function (Blueprint $table) {
                if(!Schema::hasColumn('d_incomes','decleration_id')){
                    $table->string('decleration_id')->comment('The  assessment is decleared for');
                }
            });
    
            Schema::table('d_deductions', function (Blueprint $table) {
                if(!Schema::hasColumn('d_deductions','decleration_id')){
                    $table->string('decleration_id')->comment('The decleration_id assessment is decleared for');
                }
            });
            Schema::table('d_reliefs', function (Blueprint $table) {
                if(!Schema::hasColumn('d_reliefs','decleration_id')){
                    $table->string('decleration_id')->comment('The decleration_id assessment is decleared for');
                }
            });
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('d_incomes', function (Blueprint $table) {
            if(Schema::hasColumn('d_incomes','decleration_id')){
                $table->dropColumn('decleration_id');
            }
        });

        Schema::table('d_deductions', function (Blueprint $table) {
            if(Schema::hasColumn('d_deductions','decleration_id')){
                $table->dropColumn('decleration_id');
            }
        });
        
        Schema::table('d_reliefs', function (Blueprint $table) {
            if(Schema::hasColumn('d_reliefs','decleration_id')){
                $table->dropColumn('decleration_id');
            }
        });
    }
}
