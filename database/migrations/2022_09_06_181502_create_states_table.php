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
        Schema::create('states', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('abbreviation')->unique();
            $table->string('title')->unique();
            $table->string('license_number')->unique()->nullable();
            $table->decimal('additional_cost', 10, 2)->nullable()->default(0);
            $table->decimal('sales_tax', 10, 2)->nullable()->default(0);
            $table->enum('type', ["not-covered", "processing", "covered"]);
            $table->string('site_url')->nullable();
            $table->string('meta_title');
            $table->text('meta_description');
            $table->text('service_agreement_details')->nullable();
            $table->boolean('show_article')->default(false);
            $table->boolean('is_active')->default(false);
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
        Schema::dropIfExists('states');
    }
};
