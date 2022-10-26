<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddProjectionIdColumnToFileProjectionCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('file_projection_comments', function (Blueprint $table) {
            $table->string('projection_id')->nullable();

            // $table->foreign('projection_id')
            //     ->references('projection_id')
            //     ->on('file_projections')
            //     ->onDelete('SET NULL');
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
            // Schema::dropIfExists('file_projection_comments');
            $table->dropColumn('projection_id');
        });
    }
}
