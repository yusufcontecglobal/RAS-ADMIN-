<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColsToAnnualReturnUploadsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('annual_return_uploads', function (Blueprint $table) {
            $table->string('tin')->nullable();
            $table->date('date_promoted')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('annual_return_uploads', function (Blueprint $table) {
            $table->dropColumn('tin');
            $table->dropColumn('date_promoted');
        });
    }
}
