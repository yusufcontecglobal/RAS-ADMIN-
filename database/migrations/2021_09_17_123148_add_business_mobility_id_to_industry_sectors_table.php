<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBusinessMobilityIdToIndustrySectorsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('industry_sectors', function (Blueprint $table) {
            $table->foreignId('business_mobility_id')->after('name')->default(null);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('industry_sectors', 'business_mobility_id')) {
            Schema::table('industry_sectors', function (Blueprint $table) {
                // $table->dropForeign(['business_mobility_id']);
                $table->dropColumn('business_mobility_id');
            });
            
        }
    }
}
