<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRegistrationProcessesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('registration_processes', function (Blueprint $table) {
            $table->id();

            // step 1 of sign up
            $table->string('rc_number');

            $table->unsignedBigInteger('taxpayer_type_id')->comment('which taxpayer type? corporate, individual, etc.');
            $table->foreign('taxpayer_type_id')->references('id')->on('taxpayer_types')->onDelete('CASCADE');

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
        Schema::dropIfExists('registration_processes');
    }
}
