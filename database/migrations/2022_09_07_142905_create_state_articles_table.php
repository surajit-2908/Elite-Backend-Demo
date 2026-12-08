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
        Schema::create('state_articles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('state_id')->unique();
            $table->foreignUuid('author_id');
            $table->date('publish_date');
            $table->string('banner_image');
            $table->string('banner_image_alternate_text');
            $table->string('meta_title');
            $table->text('meta_description');
            $table->string('title');
            $table->text('description');
            $table->unsignedBigInteger('view_count')->default(0);
            $table->time('average_reading_time')->default('00:00:00');
            $table->timestamps();

            $table->foreign('state_id')->references('id')->on('states')
                ->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('author_id')->references('id')->on('authors')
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
        Schema::dropIfExists('state_articles');
    }
};
