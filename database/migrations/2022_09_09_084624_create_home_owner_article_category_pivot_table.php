<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('home_owner_article_category_pivot', function (Blueprint $table) {
            $table->foreignUuid('home_owner_category_id');
            $table->foreignUuid('home_owner_article_id');
            $table->primary(['home_owner_category_id', 'home_owner_article_id'], 'home_owner_article_primary_index');

            $table->foreign('home_owner_category_id', 'home_owner_category_relation')->references('id')->on('home_owner_categories')
                ->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('home_owner_article_id', 'home_owner_article_relation')->references('id')->on('home_owner_articles')
                ->onUpdate('cascade')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('home_owner_article_category_pivot');
    }
};
