<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerAgreementUpcomingPayment extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        "customer_agreement_id",
        "installment_number",
        "amount_paid",
        "remaining_amount",
        "payment_method",
        "due_date",
    ];

    public function customerAgreement()
    {
        $this->belongsTo(CustomerAgreement::class, 'customer_agreement_id', 'id');
    }
}
