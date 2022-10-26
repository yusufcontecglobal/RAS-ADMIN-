<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMDARevenueSubHeadsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('m_d_a_revenue_sub_heads', function (Blueprint $table) {
            $table->id();
            $table->foreignId("mda_revenue_head_id")
            ->constrained('m_d_a_revenue_heads','id')
            ->onUpdate("cascade")->onDelete("cascade");
            // $table->foreignId("mda_revenue_head_code")
            // ->constrained('m_d_a_revenue_heads','mda_revenue_code')
            // ->onUpdate("cascade")->onDelete("Cascade");
            $table->string("mda_revenue_subhead_code");
            $table->string("mda_revenue_rule_name");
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
        Schema::dropIfExists('m_d_a_revenue_sub_heads');
    }
}
