<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBusinessPremiseColumnToBusinessesTbale extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('businesses', function (Blueprint $table) {
            if(!Schema::hasColumn('businesses','business_premise')){
                $table->enum('business_premise',['Urban','Rural'])->default('Urban');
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
        Schema::table('businesses', function (Blueprint $table) {
            if(Schema::hasColumn('businesses','business_premise')){
                $table->dropColumn('business_premise');
            }
        });
    }
}
