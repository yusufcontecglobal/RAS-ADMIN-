<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDirectAssessmentUpdatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('direct_assessment_updates', function (Blueprint $table) {
            $table->id();

            $table->text('reassessment_reason')->nullable();

            $table->double('self_assessed_income')->default(0);
            $table->double('self_assessed_tax')->default(0);
            $table->double('revised_assessment_income')->default(0);
            $table->double('revised_assessment_tax')->default(0);
            $table->double('amount_paid')->default(0);
            $table->boolean('is_boj')->default(false);

            $table->dateTime('reassessment_date');
            
            $table->unsignedBigInteger('direct_assessment_id');
            $table->foreign('direct_assessment_id')
                    ->references('id')
                    ->on('direct_assessments');
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->foreign('invoice_id')
                    ->references('id')
                    ->on('invoices');
            $table->unsignedBigInteger('tax_office_id');
            $table->foreign('tax_office_id')
                    ->references('id')
                    ->on('tax_offices');
            $table->unsignedBigInteger('individual_id');
            $table->foreign('individual_id')
                    ->references('id')
                    ->on('individuals');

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
        Schema::dropIfExists('direct_assessment_updates');
    }
}
