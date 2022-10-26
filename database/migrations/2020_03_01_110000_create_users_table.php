<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('phone')->nullable();

            $table->timestamp('email_verified_at')->nullable();
            $table->string('activation_token')
                ->nullable()
                ->comment('token in the activation link sent to user email after sign up');


            // 0 or false: inactive, 1 or true: active
            $table->boolean('active')
                ->default(false)
                ->comment('0: not active, 1: active');

            $table->string('profile_image')->nullable();

            // 0 or false: inactive, 1 or true: active
            $table->boolean('changed_default_password')
                ->default(false)
                ->comment('0: default password changed, 1: default password not changed');

            $table->unsignedBigInteger('taxpayer_type_id')->nullable();
            $table->foreign('taxpayer_type_id')->references('id')->on('taxpayer_types')->onDelete('SET NULL');

            // user role
            $table->unsignedBigInteger('role_id')->nullable();
            $table->foreign('role_id')->references('id')->on('roles')->onDelete('SET NULL');

            $table->unsignedBigInteger('tax_office_id')->nullable();
            $table->foreign('tax_office_id')->references('id')->on('tax_offices')->onDelete('SET NULL');

            $table->unsignedBigInteger('corporate_id')->nullable();
            $table->foreign('corporate_id')->references('id')->on('corporates')->onDelete('SET NULL');

            $table->unsignedBigInteger('application_id');
            $table->foreign('application_id')->references('id')->on('applications');

            $table->rememberToken();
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
        Schema::dropIfExists('users');
    }
}
