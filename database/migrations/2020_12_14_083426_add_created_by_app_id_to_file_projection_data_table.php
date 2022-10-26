<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCreatedByAppIdToFileProjectionDataTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('file_projection_data', function (Blueprint $table) {
            $table->unsignedBigInteger('created_by_app_id')->nullable();

            $table->foreign('created_by_app_id')->references('id')->on('applications');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('file_projection_data', function (Blueprint $table) {
            $table->dropForeign(['created_by_app_id']);
            $table->dropColumn('created_by_app_id');
        });
    }
}
