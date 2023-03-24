<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMDATypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('m_d_a_types', function (Blueprint $table) {
            $table->id();
            $table->string("mda_ref_no");
            $table->string("mda_state_code")->comment("The state given identity")->nullable();
            $table->string("mda_name");
            $table->enum("status",['active','inactive'])->default('active');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('m_d_a_types');
    }
}
