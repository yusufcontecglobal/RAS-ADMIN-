<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaxpayerIdToWhtUploadsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('wht_uploads', function (Blueprint $table) {
            $table->string('wht_unique_identifier')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('wht_uploads', function (Blueprint $table) {
            if(Schema::hasColumn('wht_uploads', 'wht_unique_identifier')){
                $table->dropColumn('wht_unique_identifier');
            }
        });
    }
}
