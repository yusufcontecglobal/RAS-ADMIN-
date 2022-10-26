<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropColsFromDARecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_a_records', function (Blueprint $table) {
            $table->dropColumn('personal_allowance');
            $table->dropColumn('pra');
            $table->dropColumn('ordinary_share');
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
            $table->double('personal_allowance')->default(0);
            $table->double('pra')->default(0);
            $table->double('ordinary_share')->default(0);
        });
    }
}
