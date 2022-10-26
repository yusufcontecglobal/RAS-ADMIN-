<?php



use Illuminate\Database\Migrations\Migration;

use Illuminate\Database\Schema\Blueprint;

use Illuminate\Support\Facades\Schema;

class AddBusinessIdToFileProjectionDataTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('file_projection_data', function (Blueprint $table) {
            if(!Schema::hasColumn('file_projection_data','business_id')){
                $table->foreignId('business_id')->nullable()->constrained();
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
        Schema::table('file_projection_data', function (Blueprint $table) {
            if(Schema::hasColumn('file_projection_data','business_id')){
                $table->dropForeign(['business_id']);
                $table->dropColumn(['business_id']);
            }
        });
    }
}
