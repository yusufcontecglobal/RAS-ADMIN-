<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DropUniqueConstriantsFromDIncomesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_incomes', function (Blueprint $table) {
            if (Schema::hasColumn('d_incomes', 'individual_id')) {
                
                if (collect(DB::select("SHOW INDEXES FROM d_incomes"))->pluck('Key_name')->contains('d_incomes_individual_id_unique')) {
                    $table->dropForeign('d_incomes_individual_id_foreign');
                    $table->dropUnique('d_incomes_individual_id_unique');
                }
            }
        });

        Schema::table('d_deductions', function (Blueprint $table) {
            if (Schema::hasColumn('d_deductions', 'individual_id')) {
                
                if (collect(DB::select("SHOW INDEXES FROM d_deductions"))->pluck('Key_name')->contains('d_deductions_individual_id_unique')) {
                    $table->dropForeign('d_deductions_individual_id_foreign');
                    $table->dropUnique('d_deductions_individual_id_unique');
                }
            }
        });

        Schema::table('d_reliefs', function (Blueprint $table) {
            if (Schema::hasColumn('d_reliefs', 'individual_id')) {
                
                if (collect(DB::select("SHOW INDEXES FROM d_reliefs"))->pluck('Key_name')->contains('d_reliefs_individual_id_unique')) {
                    $table->dropForeign('d_reliefs_individual_id_foreign');
                    $table->dropUnique('d_reliefs_individual_id_unique');
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('d_incomes', function (Blueprint $table) {
            //
        });
    }
}
