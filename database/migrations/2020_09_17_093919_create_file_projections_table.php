<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFileProjectionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('file_projections', function (Blueprint $table) {
            $table->id();
            $table->string('projection_id')->unique();
            $table->string('annual_projection_id');
            $table->unsignedBigInteger('user_id');
            $table->string('taxpayer_id');

            // 0: not forwarded by anyone at all, 1: forwarded to editor, 2: forwarded to manager
            $table->enum('forwarded_to', ['0', '1', '2'])->default('0')->comment('0: Not forwarded by anyone at all, 1: forwarded to editor, 2: forwarded to manager');

            $table->unsignedBigInteger('corporate_id');
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('created_by_app_id');

            // 0: file_projection action file_return not taken by manager, 1: file_projection action file_return taken and approve by manager
            $table->enum('file_projection_status', ['0', '1'])->default('0')->comment('0: file_projection action file_return not taken by manager, 1: file_projection action file_return taken and approve by manager');

            $table->year('projection_year')->comment('Year which projection is made for');
            $table->integer('month')->comment('Month which projection is made for');


            // date-time the schedule was forwarded 
            // updates as schedule is forwarded back and forth
            $table->timestamp('date_forwarded')->comment('date-time the schedule was forwarded, updates as schedule is forwoarded back and forth');
            $table->date('due_date')->comment('Due date for annual file projection submission');

            $table->text('comment')->nullable();
            
            $table->timestamps();
            $table->foreign('corporate_id')->references('id')->on('corporates')->onDelete('CASCADE');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('CASCADE');
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('created_by_app_id')->references('id')->on('applications');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('file_projections');
    }
}
