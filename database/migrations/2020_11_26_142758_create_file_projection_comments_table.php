<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFileProjectionCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('file_projection_comments', function (Blueprint $table) {
            $table->id();
            $table->text('comment');

            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')
                ->references('id')
                ->on('users');

            $table->string('projection_id')->nullable();

            $table->string('annual_projection_id');

            $table->foreign('projection_id')
                ->references('projection_id')
                ->on('file_projections')
                ->onDelete('SET NULL');

            $table->unsignedBigInteger('corporate_id');
            $table->foreign('corporate_id')
                ->references('id')
                ->on('corporates')
                ->onDelete('CASCADE');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('file_projection_comments');
    }
}
