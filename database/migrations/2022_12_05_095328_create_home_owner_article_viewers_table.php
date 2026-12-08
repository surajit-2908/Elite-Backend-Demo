<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('home_owner_article_viewers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('home_owner_article_id');
            $table->string('ip_address');
            $table->time('reading_time');
            $table->unique(['home_owner_article_id', 'ip_address'], 'home_owner_article_viewer_unique');
            $table->timestamps();

            $table->foreign('home_owner_article_id', 'home_owner_article_viewer_foreign')->references('id')->on('home_owner_articles')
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
        Schema::dropIfExists('home_owner_article_viewers');
    }
};
