<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeCorporateIdInInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('invoices', function (Blueprint $table) {
            Schema::disableForeignKeyConstraints();

            Schema::table('invoices', function (Blueprint $table) {
                
                $table->dropForeign(['corporate_id']);
                $table->unsignedBigInteger('corporate_id')->nullable()->change();
                
                $table->foreign('corporate_id')
                        ->references('id')
                        ->on('corporates')
                        ->onDelete('SET NULL');
            }); 

            Schema::enableForeignKeyConstraints();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('invoices', function (Blueprint $table) {
            Schema::disableForeignKeyConstraints();

        Schema::table('invoices', function (Blueprint $table) {
            $table->unsignedBigInteger('corporate_id')->change();
        });

        Schema::enableForeignKeyConstraints();
        });
    }
}
