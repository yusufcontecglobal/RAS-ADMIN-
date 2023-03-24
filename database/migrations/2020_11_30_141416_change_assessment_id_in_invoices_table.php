<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeAssessmentIdInInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();

        Schema::table('invoices', function (Blueprint $table) {
            
            $table->dropForeign(['assessment_id']);

            $table->unsignedBigInteger('assessment_id')->nullable()->change();
            
            $table->foreign('assessment_id')
                    ->references('id')
                    ->on('monthly_assessments')
                    ->onDelete('SET NULL');
        }); 

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */ 
    public function down()
    {
        Schema::disableForeignKeyConstraints();

        Schema::table('invoices', function (Blueprint $table) {
            $table->unsignedBigInteger('assessment_id')->change();
        });

        Schema::enableForeignKeyConstraints();
    }
}
