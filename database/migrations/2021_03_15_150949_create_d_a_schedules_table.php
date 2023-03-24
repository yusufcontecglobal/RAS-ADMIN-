<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDASchedulesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_a_schedules', function (Blueprint $table) {

            $table->id();

            $table->date('due_date');
            $table->integer('forwarded_to')->comment('1: to editor, 2: to manager');
            $table->timestamp('date_forwarded');

            $table->integer('assessment_status')->default(0)->comment('0: no assessment/awaiting action, 1: assessment generated');

            $table->unsignedBigInteger('individual_id');
            $table->foreign('individual_id')
                ->references('id')
                ->on('individuals');

            $table->unsignedBigInteger('tax_office_id');
            $table->foreign('tax_office_id')
                ->references('id')
                ->on('tax_offices');

            $table->unsignedBigInteger('created_by_user_id');
            $table->foreign('created_by_user_id')
                ->references('id')
                ->on('users');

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
        Schema::dropIfExists('d_a_schedules');
    }
}
