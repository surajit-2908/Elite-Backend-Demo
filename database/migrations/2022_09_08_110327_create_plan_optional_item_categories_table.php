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
        Schema::create('plan_optional_item_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->enum("plan_type", [
                "main",
                "optional"
            ])->nullable();
            $table->string('banner_image')->nullable();
            $table->text('banner_description')->nullable();
            $table->string('title');
            $table->text('description');
            $table->string('meta_title');
            $table->text('meta_description');
            $table->boolean('is_active')->default(true);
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
        Schema::dropIfExists('plan_optional_item_categories');
    }
};
