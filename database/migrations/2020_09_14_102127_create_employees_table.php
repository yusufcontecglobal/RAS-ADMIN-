<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEmployeesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            
            $table->string('bvn')->unique();
            $table->string('taxpayer_id')->unique();
            $table->string('tin')->unique()->nullable();
            $table->string('email')->unique()->nullable();

            $table->string('designation'); 

            $table->string('title')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('nationality')->nullable();
 
            $table->string('tax_year');
            $table->string('tax_month');

            $table->string('gross_income')->default('0');
            $table->string('nhis')->default('0');
            $table->string('nhf')->default('0');
            $table->string('pension')->default('0');
            $table->string('cra')->default('0');      

            $table->string('zip_code')->nullable();
            $table->string('other_income')->nullable();
            $table->string('phone')->nullable();
            
            $table->integer('start_month');

            // 0: inactive, 1: active
            $table->boolean('status')
                  ->default(true)
                  ->comment('0: not active, 1: active');

            $table->unsignedBigInteger('corporate_id');
            $table->foreign('corporate_id')->references('id')->on('corporates')->onDelete('CASCADE');

            $table->unique(['bvn','corporate_id']);
            
            $table->softDeletes();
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
        Schema::dropIfExists('employees');
    }
}
