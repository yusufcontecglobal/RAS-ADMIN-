<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTrasanctionAmountToWhtUploadsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('wht_uploads', function (Blueprint $table) {
            $table->double('transaction_amount')->default(0.00);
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
            if (Schema::hasColumn('wht_uploads', 'transaction_amount')) {
              $table->dropColumn('transaction_amount');   
            }
        });
    }
}
