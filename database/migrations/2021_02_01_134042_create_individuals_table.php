<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIndividualsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    { 
        Schema::create('individuals', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('first_name');
            $table->string('surname');
            $table->string('email')->unique();
            $table->string('taxpayer_id')->unique();
            $table->string('tin')->unique();
            $table->string('phone');
            $table->string('gender');
            $table->string('nationality')->nullable();
            $table->date('date_of_birth');
            $table->string('marital_status');
            $table->string('occupation');
            $table->unsignedBigInteger('tax_office_id')->nullable();
            $table->string('home_address');
            $table->boolean('has_valid_email')->default(true);
            $table->unsignedBigInteger('created_by_app_id')->nullable();
            $table->timestamps();
            
            $table->foreign('tax_office_id')->references('id')->on('tax_offices')->onDelete('SET NULL');
            $table->foreign('created_by_app_id')->references('id')->on('applications')->onDelete('SET NULL');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('individuals');
    }
}
