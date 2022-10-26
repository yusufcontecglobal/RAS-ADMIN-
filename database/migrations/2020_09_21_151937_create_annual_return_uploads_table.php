<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAnnualReturnUploadsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('annual_return_uploads', function (Blueprint $table) {
            $table->id();
            
            $table->double('monthly_income');
            $table->double('annual_gross_income');
            $table->double('annual_tax_paid');
            $table->integer('months');

            // taxpayer_id is useful to identify employee
            // during bulk upload
            $table->string('taxpayer_id');

            $table->unsignedBigInteger('corporate_id');
            $table->foreign('corporate_id')->references('id')->on('corporates')->onDelete('CASCADE');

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
        Schema::dropIfExists('annual_return_uploads');
    }
}
