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
        Schema::create('plan_prices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('plan_optional_item_category_id');
            $table->foreignUuid('plan_property_type_id');
            $table->foreignUuid('plan_property_size_id');
            $table->decimal('price', 10, 2)->default(0.00);
            $table->timestamps();

            $table->foreign('plan_optional_item_category_id', 'plan_optional_item_category_relation')->references('id')->on('plan_optional_item_categories')
                ->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('plan_property_type_id', 'plan_property_type_relation')->references('id')->on('plan_property_types')
                ->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('plan_property_size_id', 'plan_property_size_relation')->references('id')->on('plan_property_sizes')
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
        Schema::dropIfExists('plan_prices');
    }
};
