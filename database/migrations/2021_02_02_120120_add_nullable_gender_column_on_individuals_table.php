<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddNullableGenderColumnOnIndividualsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('individuals', function (Blueprint $table) {
            $table->string('gender')->nullable()->change();
            $table->string('date_of_birth')->nullable()->change();
            $table->string('marital_status')->nullable()->change();
            $table->string('occupation')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('individuals', function (Blueprint $table) {
            $table->string('gender')->change();
            $table->string('date_of_birth')->change();
            $table->string('marital_status')->change();
            $table->string('occupation')->change();
        });
    }
}
