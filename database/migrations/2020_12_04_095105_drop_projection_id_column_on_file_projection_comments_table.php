<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropProjectionIdColumnOnFileProjectionCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('file_projection_comments', function (Blueprint $table) {
            $table->dropForeign(['projection_id']);
            $table->dropColumn('projection_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('file_projection_comments', function (Blueprint $table) {
            $table->string('projection_id');

            $table->foreign('projection_id')->references('projection_id')->on('file_projections');
        });
    }
}
