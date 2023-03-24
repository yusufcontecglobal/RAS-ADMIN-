<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFileProjectionStatusToFileProjectionCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('file_projection_comments', function (Blueprint $table) {
            // $table->string('file_projection_status')->nullable();

            // 0: file_projection action file_return not taken by manager, 1: file_projection action file_return taken and approve by manager
            $table->enum('file_projection_status', ['0', '1'])->default('0')->comment('0: file_projection action file_return not taken by manager, 1: file_projection action file_return taken and approve by manager');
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
            $table->dropColumn('file_projection_status');
        });
    }
}
