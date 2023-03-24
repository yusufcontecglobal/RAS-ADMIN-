<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMdaIdToMDAAssessmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('m_d_a_assessments', function (Blueprint $table) {
            $table->double('amount_paid')->default(0.00);
            $table->foreignId('mda_id');
            $table->enum('active_status',['active','inactive'])->default('active');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('m_d_a_assessments', function (Blueprint $table) {
            $table->dropColumn('mda_id');
            $table->dropColumn('amount_paid');
            $table->dropColumn('active_status');
        });
    }
}
