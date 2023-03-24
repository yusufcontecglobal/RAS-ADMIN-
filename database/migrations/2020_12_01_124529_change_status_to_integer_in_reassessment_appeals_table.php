<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeStatusToIntegerInReassessmentAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reassessment_appeals', function (Blueprint $table) {
            $table->integer('status')->default(0)->comment('1: accepted, 2: rejected')->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('reassessment_appeals', function (Blueprint $table) {
            $table->boolean('status')->default(false)->change();
        });
    }
}
