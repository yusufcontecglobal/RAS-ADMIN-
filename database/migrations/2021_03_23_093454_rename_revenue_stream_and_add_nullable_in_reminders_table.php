<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RenameRevenueStreamAndAddNullableInRemindersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reminders', function (Blueprint $table) {
            $table->string('taxpayer_name')->nullable()->change();
            $table->string('taxpayer_id')->nullable()->change();
            $table->string('reminder_type')->nullable()->change();
            $table->string('date_sent')->nullable()->change();
            $table->string('revenue_stream')->nullable()->change();
            $table->string('no_of_times_sent')->nullable()->change();
            $table->renameColumn('revenue_stream', 'application_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('reminders', function (Blueprint $table) {
            //
        });
    }
}
