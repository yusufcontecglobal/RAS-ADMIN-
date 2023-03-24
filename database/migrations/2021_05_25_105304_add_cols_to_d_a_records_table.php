<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColsToDARecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_a_records', function (Blueprint $table) {
            $table->double('total_income')->default(0);
            $table->double('gross_income')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('d_a_records', function (Blueprint $table) {
            $table->dropColumn('total_income');
            $table->dropColumn('gross_income');
        });
    }
}
