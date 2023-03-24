<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddApprovalStatusToDirectAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('direct_assessments', function (Blueprint $table) {
            $table->string('approval_status')->default(0)->comment('0: default/not approved, 1: approved, 2: rejected?');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('direct_assessments', function (Blueprint $table) {
            $table->dropColumn('approval_status');
        });
    }
}
