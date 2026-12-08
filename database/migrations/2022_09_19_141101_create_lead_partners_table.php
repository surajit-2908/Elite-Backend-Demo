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
        Schema::create('lead_partners', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name')->unique();
            $table->enum('type', [
                "affiliate",
                "email",
                "print",
                "referral",
                "search",
                "social",
                "tv",
            ])->nullable();
            $table->string('phone_number')->unique();
            $table->time('opening_time')->default('00:00:00');
            $table->time('closing_time')->default('23:59:59');
            $table->string('api_key')->unique();
            $table->text('scripts')->nullable();
            $table->json('data')->nullable();
            $table->string('url')->unique();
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
        Schema::dropIfExists('lead_partners');
    }
};
