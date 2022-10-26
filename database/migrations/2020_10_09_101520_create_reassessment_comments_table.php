<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReassessmentCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('reassessment_comments', function (Blueprint $table) {
            $table->id();
            
            $table->text('comment');

            $table->unsignedBigInteger('user_id')->comment('id of the editor/manager in the organisation that forwarded the schedule');
            $table->foreign('user_id')
                    ->references('id')
                    ->on('users');

            $table->unsignedBigInteger('reassessment_id');
            $table->foreign('reassessment_id')
                    ->references('id')
                    ->on('reassessments')
                    ->onDelete('CASCADE');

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
        Schema::dropIfExists('reassessment_comments');
    }
}
