<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDReliefsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_reliefs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('individual_id')->unique();

            $table->double('cra')->default(0)->comment('Consolidated Relief Allowance');
             $table->double('pra')->default(0)->comment('Personal Relief Allowance');
            $table->double('nhis')->default(0)->comment('National Health Insurance Scheme');
            $table->double('nhf')->default(0)->comment('National Housing Fund');
            $table->double('life_assurance')->default(0);
            $table->double('nps')->default(0)->comment('National Pension Scheme');
             $table->double('personal_allowance')->default(0);
            $table->double('osh')->default(0)->comment('Ordinary Share Holding');
            $table->timestamps();

            $table->foreign('individual_id')->references('id')->on('individuals')->onDelete('CASCADE');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('d_reliefs');
    }
}
