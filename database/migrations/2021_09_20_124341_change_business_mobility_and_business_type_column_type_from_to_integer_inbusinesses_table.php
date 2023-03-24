<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ChangeBusinessMobilityAndBusinessTypeColumnTypeFromToIntegerInbusinessesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // I am having a chanlege editing enum column type integer that is while I am going through this path
        Schema::table('businesses', function (Blueprint $table) {
               if (Schema::hasColumn('businesses', 'business_mobility')) {
                   $table->dropColumn('business_mobility');
               }
               if (Schema::hasColumn('businesses', 'business_type')) {
                   $table->dropColumn('business_type');
               }
    //    I have created this migration in another file
            //  if(!Schema::hasColumn('businesses', 'business_mobility')) {
            //        $table->integer('business_mobility');
            //    }
            //  if(!Schema::hasColumn('businesses', 'business_type')) {
            //        $table->integer('business_type');
            //    }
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
            //
        });
    }
}
