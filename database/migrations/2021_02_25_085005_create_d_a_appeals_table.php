<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDAAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_a_appeals', function (Blueprint $table) {
            $table->id();

            $table->string('taxpayer_id');
            $table->boolean('submitted')->default(false);
            $table->string('file_url');
            $table->string('message_title');
            $table->text('message');
            $table->text('admin_message')->nullable();

            $table->integer('status')->default(0)->comment('0: Default, 1: Accepted, 2: Rejected');

            $table->unsignedBigInteger('direct_assessment_id');
            $table->unsignedBigInteger('individual_id');
            $table->unsignedBigInteger('user_id');

            $table->foreign('direct_assessment_id')
                    ->references('id')
                    ->on('direct_assessments'); 
            
            $table->foreign('individual_id')
                    ->references('id')
                    ->on('individuals'); 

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
        Schema::dropIfExists('d_a_appeals');
    }
}
