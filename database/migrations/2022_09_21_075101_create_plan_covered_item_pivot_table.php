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
        Schema::create('plan_covered_item_pivot', function (Blueprint $table) {
            $table->foreignUuid('plan_optional_item_category_id');
            $table->foreignUuid('plan_covered_item_id');
            $table->primary(['plan_optional_item_category_id', 'plan_covered_item_id'], 'plan_covered_item_primary_index');

            $table->foreign('plan_optional_item_category_id', 'plan_optional_item_relation')->references('id')->on('plan_optional_item_categories')
                ->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('plan_covered_item_id', 'plan_covered_item_relation')->references('id')->on('plan_covered_items')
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
        Schema::dropIfExists('plan_covered_item_pivot');
    }
};
