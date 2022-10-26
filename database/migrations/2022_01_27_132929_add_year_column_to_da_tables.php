<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddYearColumnToDaTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_incomes', function (Blueprint $table) {
            if(!Schema::hasColumn('d_incomes','year')){
                $table->year('year')->comment('The year assessment is decleared for');
            }
        });

        Schema::table('d_deductions', function (Blueprint $table) {
            if(!Schema::hasColumn('d_deductions','year')){
                $table->year('year')->comment('The year assessment is decleared for');
            }
        });
        Schema::table('d_reliefs', function (Blueprint $table) {
            if(!Schema::hasColumn('d_reliefs','year')){
                $table->year('year')->comment('The year assessment is decleared for');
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
        Schema::table('d_incomes', function (Blueprint $table) {
            if(Schema::hasColumn('d_incomes','year')){
                $table->dropColumn('year');
            }
        });

        Schema::table('d_deductions', function (Blueprint $table) {
            if(Schema::hasColumn('d_deductions','year')){
                $table->dropColumn('year');
            }
        });
        
        Schema::table('d_reliefs', function (Blueprint $table) {
            if(Schema::hasColumn('d_reliefs','year')){
                $table->dropColumn('year');
            }
        });
    }
}
