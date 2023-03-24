<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RenameRcNumberToCacNumber extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('registration_processes', function (Blueprint $table) {
            $table->renameColumn('rc_number', 'cac_number');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('registration_processes', function (Blueprint $table) {
            $table->renameColumn('cac_number', 'rc_number');
        });
    }
}
