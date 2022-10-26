<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDeclerationRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('decleration_records', function (Blueprint $table) {
            $table->id();
            $table->year('year');
            $table->string('taxpayer_id');
            $table->string('decleration_id')->unique();
            $table->foreignId('d_reliefs_id');
            $table->foreignId('d_income_id');
            $table->foreignId('tax_office_id');
            $table->foreignId('created_by_app_id');
            $table->foreignId('d_deduction_id');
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
        Schema::dropIfExists('decleration_records');
    }
}
