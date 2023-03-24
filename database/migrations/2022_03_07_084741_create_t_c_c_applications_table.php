<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTCCApplicationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('t_c_c_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_office_id')->constrained();
            $table->enum('application_status',['approved','with_head_of_station','with_executive_chairman','declined','with_executive_director','with_tax_officer'])->default('with_head_of_station');
            $table->string("tcc_tracking_number");
            $table->string('taxpayer_id')->comment('ID of the taxpayer that made the application');
            $table->string('tcc_number')->comment('This will be generated after approval by executive director. Make it null for now')->nullable();
            $table->year('application_year');
            $table->date('application_date');
            $table->enum('status',['valid','expired'])->default('valid')->comment('wether expired or valid');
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
        Schema::dropIfExists('t_c_c_applications');
    }
}
