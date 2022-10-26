<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReassessItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('reassess_items', function (Blueprint $table) {
            $table->id();

            $table->text('item_description');
            $table->double('amount');

            $table->unsignedBigInteger('reassessment_id');
            $table->foreign('reassessment_id')
                    ->references('id')
                    ->on('reassessments')
                    ->onDelete('CASCADE');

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
        Schema::dropIfExists('reassess_items');
    }
}
