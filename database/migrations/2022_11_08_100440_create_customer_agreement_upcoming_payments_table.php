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
        Schema::create('customer_agreement_upcoming_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('customer_agreement_id');
            $table->unsignedInteger('installment_number');
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->decimal('remaining_amount', 10, 2)->default(0);
            $table->enum('payment_method', [
                "credit-debit-card",
                "escrow-invoice"
            ]);
            $table->date('due_date')->nullable();
            $table->timestamps();

            $table->unique([
                'customer_agreement_id',
                'installment_number',
            ], 'customer_agreement_upcoming_payment_unique');
            $table->foreign('customer_agreement_id', 'customer_agreement_foreign')->references('id')->on('customer_agreements')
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
        Schema::dropIfExists('customer_agreement_upcoming_payments');
    }
};
