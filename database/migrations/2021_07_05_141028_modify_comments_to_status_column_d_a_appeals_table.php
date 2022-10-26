<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyCommentsToStatusColumnDAAppealsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        
        Schema::table('d_a_appeals', function(Blueprint $table) {
            $table->string('status')->comment('0: Default, 1: Accepted, 2: Rejected, 3: Invite For Meeting')->change();
        });
    }
    
    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('status_column_d_a_appeals', function (Blueprint $table) {
            //
        });
    }
}
