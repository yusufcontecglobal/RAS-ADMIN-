<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLandsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('lands', function (Blueprint $table) {
            $table->id();

            $table->string('land_id')->unique();
            
            $table->foreignId('taxpayer_role_id')->constrained();

            $table->string('land_name');
            $table->string('house_number');
            $table->string('street_name');
            $table->string('off_street_name');

            $table->foreignId('location_id')->constrained();
            $table->foreignId('ward_id')->constrained();

            $table->foreignId('land_ownership_id')->nullable()->constrained();
            $table->foreignId('land_purpose_id')->constrained();

            $table->string('land_length');
            $table->string('land_breadth');
            $table->string('co_ref_number');

            $table->string('latitude');
            $table->string('longitude');

            $table->unsignedBigInteger('created_by_app_id')
                ->comment('Which application id created this');
            
            $table->foreign('created_by_app_id')
                ->references('id')
                ->on('applications');
            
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
        Schema::dropIfExists('lands');
    }
}
