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
        Schema::create('state_article_viewers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('state_article_id');
            $table->string('ip_address');
            $table->time('reading_time');
            $table->unique(['state_article_id', 'ip_address']);
            $table->timestamps();

            $table->foreign('state_article_id')->references('id')->on('state_articles')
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
        Schema::dropIfExists('state_article_viewers');
    }
};
