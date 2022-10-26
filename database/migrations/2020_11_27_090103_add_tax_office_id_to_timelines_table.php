<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaxOfficeIdToTimelinesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('timelines', function (Blueprint $table) {
            $table->unsignedBigInteger('tax_office_id')->nullable();
            $table->foreign('tax_office_id')
                    ->references('id')
                    ->on('tax_offices')
                    ->onDelete('SET NULL');    
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('timelines', function (Blueprint $table) {            
            $table->dropForeign('timelines_tax_office_id_foreign');
            $table->dropColumn('tax_office_id');
        });
    }
}
