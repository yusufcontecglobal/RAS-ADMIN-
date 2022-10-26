<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropUniqueColsInEmployeesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropUnique(['bvn']);
            $table->dropUnique(['bvn','corporate_id']);
            $table->dropUnique(['tin']);
            $table->dropUnique(['email']);
            $table->dropUnique(['phone']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->unique(['bvn']);
            $table->unique(['bvn','corporate_id']);
            $table->unique(['tin']);
            $table->unique(['email']);
            $table->unique(['phone']);
        });
    }
}
