<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpdateCorporateColumnInTimelinesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('timelines', function (Blueprint $table) {
            if (Schema::hasColumn('timelines', 'corporate_id')) {
                
                if (collect(DB::select("SHOW INDEXES FROM timelines"))->pluck('Key_name')->contains('timelines_corporate_id_foreign')) {
                    $table->dropForeign('timelines_corporate_id_foreign');
                    $table->dropIndex('timelines_corporate_id_foreign');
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
        Schema::table('timelines', function (Blueprint $table) {
            //
        });
    }
}
