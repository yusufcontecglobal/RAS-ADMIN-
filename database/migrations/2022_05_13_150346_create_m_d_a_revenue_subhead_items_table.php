<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMDARevenueSubheadItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('m_d_a_revenue_subhead_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mda_revenue_subhead_id');
            // ->constrained('m_d_a_revenue_sub_heads','id')
            // ->onUpdate("cascade")->onDelete("cascade");
            $table->string('mda_revenue_subhead_item_code');
            $table->string('mda_revenue_subhead_item_name');
            $table->double('tax_base_amount')->default(0.00);
            $table->double('tax_amount')->default(0.00);
            $table->string("percentage")->nullable();
            $table->foreignId("computation_id")
            ->constrained('m_d_a_computations','id')->onUpdate('cascade')->onDelete('cascade');
            $table->foreignId("frequency_id")
            ->constrained('m_d_a_frequencies','id')->onUpdate('cascade')->onDelete('cascade');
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
        Schema::dropIfExists('m_d_a_revenue_subhead_items');
    }
}
