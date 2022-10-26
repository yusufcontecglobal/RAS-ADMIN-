<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCorporatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('corporates', function (Blueprint $table) {
            $table->id();

            $table->string('email')->unique();
            $table->string('rc_number')->unique();
            $table->string('tin')->unique();

            $table->string('taxpayer_id')->unique();

            $table->string('phone');
            $table->string('company_name');
            $table->string('contact_address');
            $table->string('phone_2')->nullable();
            $table->string('email_2')->nullable();

            // 0: inactive, 1: active
            $table->boolean('status')
                ->default(true)
                ->comment('0: not active, 1: active');

            $table->unsignedBigInteger('industry_sector_id')->nullable();
            $table->string('corporate_logo')->nullable();
            $table->foreign('industry_sector_id')->references('id')->on('industry_sectors')->onDelete('SET NULL');

            $table->unsignedBigInteger('tax_office_id')->nullable();
            $table->foreign('tax_office_id')->references('id')->on('tax_offices')->onDelete('SET NULL');

            $table->unsignedBigInteger('created_by_app_id')->nullable()->comment('which application id created this corporate');
            $table->foreign('created_by_app_id')->references('id')->on('applications')->onDelete('SET NULL');
            
            $table->unsignedBigInteger('economic_activity_id')->nullable();
            $table->foreign('economic_activity_id')->references('id')->on('economic_activities')->onDelete('SET NULL');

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
        Schema::dropIfExists('corporates');
    }
}
