<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropColsFromDReliefsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_reliefs', function (Blueprint $table) {
            // $table->dropColumn('pra');
            $table->dropColumn('osh');
            // $table->dropColumn('personal_allowance');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('d_reliefs', function (Blueprint $table) {
            // $table->double('pra')->default(0);
            $table->double('osh')->default(0);
            // $table->double('personal_allowance')->default(0);
        });
    }
}
