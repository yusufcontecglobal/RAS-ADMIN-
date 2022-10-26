<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCreatedByAppIdToFileProjectionCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('file_projection_comments', function (Blueprint $table) {
            $table->unsignedBigInteger('created_by_app_id');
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
            $table->dropColumn('created_by_app_id');
        });
    }
}
