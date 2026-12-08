<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CustomerAgreementUpcomingPaymentResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "installmentNumber" => $this->installment_number,
            "amountPaid" => $this->amount_paid,
            "remainingAmount" => $this->remaining_amount,
            "paymentMethod" => $this->payment_method,
            "dueDate" => $this->due_date,
        ];
    }
}
