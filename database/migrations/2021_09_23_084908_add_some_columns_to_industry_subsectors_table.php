<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSomeColumnsToIndustrySubsectorsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('industry_subsectors', function (Blueprint $table) {
          $table->string('business_type')->nullable()->after('industry_sector_id');
          $table->string('business_mobility')->nullable()->after('industry_sector_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('industry_subsectors', function (Blueprint $table) {
            $cols = ['business_type','business_mobility'];
            foreach($cols as $col){
                if (Schema::hasColumn('industry_subsectors', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
}
