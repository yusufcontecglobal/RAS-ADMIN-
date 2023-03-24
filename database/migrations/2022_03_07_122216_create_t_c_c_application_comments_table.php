<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTCCApplicationCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('t_c_c_application_comments', function (Blueprint $table) {
            $table->id();
            $table->string('tcc_tracking_number')->comment('from the TCC table');
            $table->text('comment');
            $table->string('revenue_officer_id')->comment('Id of the Revenue user that made a particular comment');
            $table->date('comment_date');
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
        Schema::dropIfExists('t_c_c_application_comments');
    }
}
