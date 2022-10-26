<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOldInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('old_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('payment_ref')->nullable();

            $table->integer('payment_status')->default(0)->comment(
                '0: not paid, 1: paid, 2: payment reversed, 3: failed'
            );
        
            $table->double('amount_due');
            $table->double('amount_paid')->default(0);
            $table->string('invoice_number');
            $table->text('description')->nullable();
            $table->string('invoice_preview_url');
            $table->string('payment_url');
            $table->string('payer_id')->nullable();
            $table->string('customer_id')->nullable();
            $table->string('customer_primary_contact_id')->nullable();
            $table->string('recipient')->nullable();
            $table->string('email')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('tin')->nullable();
            $table->string('mda_name')->nullable();
            $table->string('revenue_head_name')->nullable();
            $table->string('external_ref_number')->nullable();
            $table->string('request_reference')->nullable();
            $table->boolean('is_duplicate_request_reference')->default(false);

            $table->unsignedBigInteger('corporate_id')->nullable();
            $table->foreign('corporate_id')
                    ->references('id')
                    ->on('corporates');

            $table->unsignedBigInteger('assessment_id')->nullable();
            $table->foreign('assessment_id')
                    ->references('id')
                    ->on('monthly_assessments'); 

            $table->unsignedBigInteger('reassessment_id')->nullable();
            $table->foreign('reassessment_id')
                    ->references('id')
                    ->on('reassessments'); 

            $table->unsignedBigInteger('direct_assessment_id')->nullable();
            $table->foreign('direct_assessment_id')
                    ->references('id')
                    ->on('direct_assessments'); 

            $table->unsignedBigInteger('individual_id')->nullable();
            $table->foreign('individual_id')
                    ->references('id')
                    ->on('individuals');
                    
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')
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
        Schema::dropIfExists('old_invoices');
    }
}
