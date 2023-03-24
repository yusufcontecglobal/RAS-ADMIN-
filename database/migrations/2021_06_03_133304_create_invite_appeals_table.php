<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInviteAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('invite_appeals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('da_appeals_id')->nullable();
            $table->unsignedBigInteger('reassessment_appeals_id')->nullable();
            $table->date('invite_date')->nullable()->comment('date of Invite of the appeal to the user');
            $table->time("invite_time")->nullable()->comment('time of Invite of the appeal to the user');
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
        Schema::dropIfExists('invite_appeals');
    }
}
