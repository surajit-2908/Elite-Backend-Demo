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
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('role_id');
            $table->string('cover_picture')->nullable();
            $table->string('profile_picture')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email_address');
            $table->string('email_otp')->nullable();
            $table->dateTime('email_verified_at')->nullable();
            $table->string('phone_country_code')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('phone_otp')->nullable();
            $table->dateTime('phone_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->string('fcm_token')->nullable();
            $table->json('user_settings')->nullable();
            $table->enum('status', ['pending', 'approved', 'declined', 'suspended', 'deleted'])->default("pending");
            $table->timestamps();

            $table->foreign('role_id')->references('id')->on('roles')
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
        Schema::dropIfExists('users');
    }
};
