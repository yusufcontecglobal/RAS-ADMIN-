<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPenaltyAndInterestColumnsToReassessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reassessments', function (Blueprint $table) {
            $table->double('penalty')->default(0.00);
            $table->double('interest')->default(0.00);
            $table->integer('interest_rate')->default(0);
            $table->integer('penalty_rate')->default(0);
        });
    }
    
    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('reassessments', function (Blueprint $table) {
            //
            $table->dropColumn('penalty');
            $table->dropColumn('interest');
            $table->dropColumn('interest_rate');
            $table->dropColumn('penalty_rate');
        });
    }
}
