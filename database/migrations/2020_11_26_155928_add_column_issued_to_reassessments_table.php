<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumnIssuedToReassessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reassessments', function (Blueprint $table) {
            // 0: reassessment NOT issued.
            // 1: reassessment issued.
            $table->boolean('issued')
                  ->default(false)
                  ->comment('0: reassessment NOT issued. Still pending. 1: reassessment issued.');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('reassessments', function (Blueprint $table) {
            $table->dropColumn('issued');
        });
    }
}
