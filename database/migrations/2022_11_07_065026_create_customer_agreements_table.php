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
        Schema::create('customer_agreements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('state_id');
            $table->string('state_code');
            $table->string('agreement_number');
            $table->unsignedInteger('agreement_version');
            $table->date('agreement_purchase_date');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('phone_country_code')->default('+1');
            $table->string('phone_number');
            $table->string('email_address');
            $table->json('property_address');
            $table->foreignUuid('plan_property_type_id');
            $table->string('plan_property_type_name');
            $table->foreignUuid('plan_property_size_id');
            $table->string('plan_property_size_name');
            $table->foreignUuid('main_plan_id');
            $table->json('main_plan_details');
            $table->foreignUuid('optional_plan_id')->nullable();
            $table->json('optional_plan_details')->nullable();
            $table->decimal('service_fee', 10, 2)->default(0);
            $table->enum('coverage_term', [
                'Monthly',
                '1 Year',
                '2 Years',
                '3 Years',
                '4 Years',
                '5 Years',
            ]);
            $table->enum('free_month', [
                '1 Month',
                '2 Months',
                '3 Months',
                '4 Months',
                '5 Months',
                '6 Months',
            ])->nullable();
            $table->unsignedInteger('waiting_period')->default(0);
            $table->date('agreement_start_date');
            $table->date('agreement_end_date')->nullable();
            $table->json('mailing_address')->nullable();
            $table->decimal('agreement_price', 10, 2)->default(0);
            $table->decimal('surcharge_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->enum('payment_type', [
                "Monthly",
                "Full Payment",
                "2 Payments",
                "3 Payments",
                "4 Payments",
                "5 Payments",
                "6 Payments",
            ]);
            $table->decimal('down_payment_amount', 10, 2)->default(0);
            $table->decimal('remaining_amount', 10, 2)->default(0);
            $table->enum('payment_method', [
                "credit-debit-card",
                "escrow-invoice"
            ]);
            $table->string('payment_information')->nullable();
            $table->unsignedInteger('day_of_monthly_payment')->nullable();
            $table->date('escrow_due_date')->nullable();
            $table->timestamps();

            $table->unique([
                'agreement_number',
                'agreement_version',
            ]);
            $table->foreign('state_id')->references('id')->on('states')
                ->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('plan_property_type_id', 'plan_property_type_foreign')->references('id')->on('plan_property_types')
                ->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('plan_property_size_id', 'plan_property_size_foreign')->references('id')->on('plan_property_sizes')
                ->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('main_plan_id')->references('id')->on('plan_optional_item_categories')
                ->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('optional_plan_id')->references('id')->on('plan_optional_item_categories')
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
        Schema::dropIfExists('customer_agreements');
    }
};
