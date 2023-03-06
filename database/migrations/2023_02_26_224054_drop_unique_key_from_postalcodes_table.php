<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropUniqueKeyFromPostalcodesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('postalcodes', function (Blueprint $table) {
            if(Schema::hasColumn("postalcodes","postalcode")){
              
                $table->dropUnique(["postalcode"]);
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('postalcodes', function (Blueprint $table) {
            //
        });
    }
}
