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
        Schema::create('plan_covered_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('image')->nullable();
            $table->string('image_thumbnail')->nullable();
            $table->string('title');
            $table->text('description');
            $table->decimal('average_cost_for_repair', 10, 2)->nullable()->default(0);
            $table->decimal('average_cost_for_replacement', 10, 2)->nullable()->default(0);
            $table->text('coverage_highlights')->nullable();
            $table->text('additional_information')->nullable();
            $table->text('what_we_cover');
            $table->text('type_of_system_we_cover')->nullable();
            $table->text('additional_information_for_what_we_cover')->nullable();
            $table->text('not_covered')->nullable();
            $table->text('following_system_types_not_covered')->nullable();
            $table->text('additional_information_for_not_covered')->nullable();
            $table->text('freon_coverage')->nullable();
            $table->text('maximum_coverage')->nullable();
            $table->decimal('standard_price', 10, 2)->default(0);
            $table->decimal('custom_price', 10, 2)->default(0);
            $table->decimal('maximum_coverage_increase_fee', 5, 2)->nullable()->default(0);
            $table->decimal('maximum_coverage_decrease_fee', 5, 2)->nullable()->default(0);
            $table->decimal('maximum_allowed_decrease', 10, 2)->nullable()->default(0);
            $table->decimal('maximum_allowed_increase', 10, 2)->nullable()->default(0);
            $table->decimal('item_removal_price', 10, 2)->nullable()->default(0);
            $table->enum('item_type', [
                'appliances',
                'systems'
            ]);
            $table->boolean('is_active', 10, 2)->default(true);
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
        Schema::dropIfExists('plan_covered_items');
    }
};
