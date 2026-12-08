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
        Schema::create('lead_posting_filters', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('ip_address');
            $table->json("frontend_payload");
            $table->json("validation_api_response");
            $table->json("vpn_api_response")->nullable();
            $table->boolean('is_blocked')->default(false);
            $table->foreignUuid('manually_allowed_by')->nullable();
            $table->dateTimeTz('manually_allowed_at')->nullable();
            $table->timestamps();

            $table->foreign('manually_allowed_by')->references('id')->on('users')
                ->onUpdate('cascade')->onDelete('SET NULL');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('lead_posting_filters');
    }
};
