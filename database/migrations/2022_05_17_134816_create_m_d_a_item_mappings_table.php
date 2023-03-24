<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMDAItemMappingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('m_d_a_item_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mda_id');
            // ->constrained('m_d_a_types','id')->onDelete('cascade')->onUpdate('cascade');

            $table->foreignId('subhead_item_id');
            // ->constrained('m_d_a_revenue_subhead_items','id')->onDelete('cascade')->onUpdate('cascade');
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
        Schema::dropIfExists('m_d_a_item_mappings');
    }
}
