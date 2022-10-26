<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class TaxOfficeIdToBusinessPremissRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('business_premiss_assessment_records', function (Blueprint $table) {
            if(!Schema::hasColumn('business_premiss_assessment_records','tax_office_id')){
                $table->foreignId('tax_office_id');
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
        Schema::table('business_premiss_assessment_records', function (Blueprint $table) {
            
            if(Schema::hasColumn('business_premiss_assessment_records','tax_office_id')){
                $table->dropColumn('tax_office_id');
            }
        });
    }
}
