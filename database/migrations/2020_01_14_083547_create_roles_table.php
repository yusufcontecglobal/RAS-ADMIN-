<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRolesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            
            $table->string('name')
                  ->comment('name given to the role');
            
            $table->integer('reference_id')->unique();

            // 0: inactive, 1: active
            $table->boolean('status')
                    ->default(true)
                    ->comment('0: not active, 1: active');

            $table->unsignedBigInteger('application_id')->comment('uniquely identifies application. E.g. Corporate, Revenue Admin');
            $table->foreign('application_id')->references('id')->on('applications')->onDelete('CASCADE');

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
        Schema::dropIfExists('roles');
    }
}
