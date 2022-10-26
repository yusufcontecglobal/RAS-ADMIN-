<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropTaxDataInIndividualsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('individuals', function (Blueprint $table) {
            $table->dropColumn('gross_income');
            $table->dropColumn('nhis');
            $table->dropColumn('nhf');
            $table->dropColumn('pension');
            $table->dropColumn('cra');
            $table->dropColumn('other_income');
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
