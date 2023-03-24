<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReassessmentAppealCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('reassessment_appeal_comments', function (Blueprint $table) {
            $table->id();
            
            $table->text('comment');

            $table->unsignedBigInteger('user_id')->comment('id of the editor/manager in the organisation that forwarded the schedule');
            $table->foreign('user_id')
                    ->references('id')
                    ->on('users');

            $table->unsignedBigInteger('appeal_id');
            $table->foreign('appeal_id')
                    ->references('id')
                    ->on('reassessment_appeals')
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
        Schema::dropIfExists('reassessment_appeal_comments');
    }
}
