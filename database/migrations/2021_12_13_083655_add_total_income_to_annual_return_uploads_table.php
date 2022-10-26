<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTotalIncomeToAnnualReturnUploadsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('annual_return_uploads', function (Blueprint $table) {
            $table->double('total_income')->default(0.00)->comment('This is basic + rent + transport + other_income');
            $table->double('other_income')->default(0.00);
            $table->double('rent')->default(0.00);
            $table->double('transport')->default(0.00);
            $table->double('basic')->default(0.00)->comment("The basic salary of the employees");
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
            $columns = ['total_income','other_income','basic'];
            foreach($columns as $col){
                if (Schema::hasColumn('annual_return_uploads', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
}
