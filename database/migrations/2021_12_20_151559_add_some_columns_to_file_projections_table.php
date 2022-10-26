<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSomeColumnsToFileProjectionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('file_projections', function (Blueprint $table) {
            $table->double('basic')->default(0.00);
            $table->double('rent')->default(0.00);
            $table->double('transport')->default(0.00);
            $table->double('life_assurance')->default(0.00);
            $table->double('nhf')->default(0.00);
            $table->double('nhis')->default(0.00);
            $table->double('other_income')->default(0.00);
            $table->double('pension')->default(0.00);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('file_projections', function (Blueprint $table) {
            $table->dropColumn('basic');
            $table->dropColumn('rent');
            $table->dropColumn('transport');
            $table->dropColumn('life_assurance');
            $table->dropColumn('nhf');
            $table->dropColumn('nhis');
            $table->dropColumn('other_income');
            $table->dropColumn('pension');
        });
    }
}
