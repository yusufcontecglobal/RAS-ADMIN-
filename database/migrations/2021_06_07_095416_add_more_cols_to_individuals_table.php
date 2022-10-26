<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMoreColsToIndividualsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('individuals', function (Blueprint $table) {
            $table->string('state_tin')->nullable();
            $table->string('normalized_state_tin')->nullable();
            $table->string('state_code')->nullable();
            $table->string('lga_code')->nullable();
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
            $table->dropColumn('state_tin');
            $table->dropColumn('normalized_state_tin');
            $table->dropColumn('state_code');
            $table->dropColumn('lga_code');
        });
    }
}
