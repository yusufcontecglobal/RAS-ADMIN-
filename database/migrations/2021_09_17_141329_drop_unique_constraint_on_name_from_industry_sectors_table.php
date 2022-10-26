<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DropUniqueConstraintOnNameFromIndustrySectorsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('industry_sectors', function (Blueprint $table) {
            if (Schema::hasColumn('industry_sectors', 'name')) {
                
                if (collect(DB::select("SHOW INDEXES FROM industry_sectors"))->pluck('Key_name')->contains('industry_sectors_name_unique')) {
                    $table->dropUnique('industry_sectors_name_unique');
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
        Schema::table('industry_sectors', function (Blueprint $table) {
            //
        });
    }
}
