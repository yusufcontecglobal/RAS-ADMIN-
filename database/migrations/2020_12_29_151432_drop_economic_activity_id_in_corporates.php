<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropEconomicActivityIdInCorporates extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('corporates', function (Blueprint $table) {
            $table->dropForeign(['economic_activity_id']);
            $table->dropColumn('economic_activity_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('corporates', function (Blueprint $table) {
            $table->unsignedBigInteger('economic_activity_id')->nullable();
            $table->foreign('economic_activity_id')->references('id')->on('economic_activities')->onDelete('SET NULL');
        });
    }
}
