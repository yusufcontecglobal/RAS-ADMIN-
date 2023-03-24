<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWhtAssessmentApealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('wht_assessment_appeals', function (Blueprint $table) {
            $table->id();

            $table->string('collector_taxpayer_id');
            $table->boolean('submitted')->default(false);
            $table->string('file_url');
            $table->string('message_title');
            $table->text('message');
            $table->text('admin_message')->nullable();

            $table->integer('status')->default(0)->comment('0: Default, 1: Accepted, 2: Rejected, 3 : Invited For Meeting');

            $table->unsignedBigInteger('wht_assessment_id');
            $table->unsignedBigInteger('collector_id');
            $table->unsignedBigInteger('user_id');

            $table->foreign('wht_assessment_id')
                ->references('id')
                ->on('wht_assessments');

            $table->foreign('user_id')
                ->references('id')
                ->on('users');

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
        Schema::dropIfExists('wht_assessment_appeals');
    }
}
