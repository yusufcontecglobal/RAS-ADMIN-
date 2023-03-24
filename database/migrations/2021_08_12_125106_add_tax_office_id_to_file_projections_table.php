<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaxOfficeIdToFileProjectionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('file_projections', function (Blueprint $table) {
            $table->foreignId('tax_office_id')->nullable()->constrained();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('file_projections', function (Blueprint $table) {
            if(Schema::hasColumn('tax_office_id')){
                $table->dropForeign(['tax_office_id']);
                $table->dropColumn('tax_office_id');
            }
        });
    }
}
