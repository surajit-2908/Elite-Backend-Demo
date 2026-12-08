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
        Schema::create('home_owner_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('banner_image')->nullable();
            $table->string('banner_image_alternate_text')->nullable();
            $table->string('title')->unique();
            $table->text('description');
            $table->string('meta_title');
            $table->text('meta_description');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('home_owner_categories');
    }
};
