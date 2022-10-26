<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRemindersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
//    2. columns :- id,taxpayer_type, taxpayer_name//, taxpayer_id//, reminder_type//, date_sent//, reciepient_email/, Revenue_stream(portal),
//              no_times_sent, deleviry_status, 
//              email_template, corporate_id//, role_id//, user_id //
    public function up()
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->string('taxpayer_name');
            $table->string('taxpayer_id');
            $table->unsignedBigInteger('corporate_id')->nullable();
            $table->unsignedBigInteger('role_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('reminder_type')->comment('Name of the email template');
            $table->date('date_sent');
            $table->string('reciepient_email');
            $table->string('revenue_stream')->comment('Mail sent from portal');
            $table->integer('no_of_times_sent')->comment('No. of times mail sent to the reciepient');
            $table->enum('delivery_status', ['0', '1'])->default('0')->comment('0: Failed, 1: Succesfull');
            $table->text('email_template');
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
        Schema::dropIfExists('reminders');
    }
}
