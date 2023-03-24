<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFaqCategoryIdToFaqs extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // work around for unit testing: sqlite requires a default value for not null cols
        $driver = Schema::connection($this->getConnection())->getConnection()->getDriverName();

        Schema::table('faqs', function (Blueprint $table) use ($driver) {
            
            if($driver === 'sqlite') {
                $table->unsignedBigInteger('faq_category_id')->default(0);
            } else {
                $table->unsignedBigInteger('faq_category_id');
            }

            $table->foreign('faq_category_id')->references('id')->on('faq_categories');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('faqs', function (Blueprint $table) {
            $table->dropForeign(['faq_category_id']);
            $table->dropColumn('faq_category_id');
        });
    }
}
