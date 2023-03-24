<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaxDataToIndividualsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('individuals', function (Blueprint $table) {
            $table->string('gross_income')->default('0');
            $table->string('nhis')->default('0');
            $table->string('nhf')->default('0');
            $table->string('pension')->default('0');
            $table->string('cra')->default('0');      
            $table->string('other_income')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('individuals', function (Blueprint $table) {
            $table->string('gross_income');
            $table->string('nhis');
            $table->string('nhf');
            $table->string('pension');
            $table->string('cra');      
            $table->string('other_income');
        });
    }
}
