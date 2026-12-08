<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerAgreement extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        "state_id",
        "state_code",
        "agreement_number",
        "agreement_version",
        "agreement_purchase_date",
        "first_name",
        "last_name",
        "phone_country_code",
        "phone_number",
        "email_address",
        "property_address",
        "plan_property_type_id",
        "plan_property_type_name",
        "plan_property_size_id",
        "plan_property_size_name",
        "main_plan_id",
        "main_plan_details",
        "optional_plan_id",
        "optional_plan_details",
        "service_fee",
        "coverage_term",
        "free_month",
        "waiting_period",
        "agreement_start_date",
        "agreement_end_date",
        "mailing_address",
        "agreement_price",
        "surcharge_amount",
        "total_amount",
        "payment_type",
        "down_payment_amount",
        "remaining_amount",
        "payment_method",
        "payment_information",
        "day_of_monthly_payment",
        "escrow_due_date",
    ];

    protected $casts = [
        "property_address" => "object",
        "main_plan_details" => "object",
        "optional_plan_details" => "object",
        "mailing_address" => "object",
    ];

    public function state()
    {
        return $this->belongsTo(State::class, 'state_id', 'id');
    }

    public function planPropertyType()
    {
        return $this->belongsTo(PlanPropertyType::class, 'plan_property_type_id', 'id');
    }

    public function planPropertySize()
    {
        return $this->belongsTo(PlanPropertySize::class, 'plan_property_size_id', 'id');
    }

    public function mainPlan()
    {
        return $this->belongsTo(PlanOptionalItemCategory::class, 'main_plan_id', 'id');
    }

    public function optionalPlan()
    {
        return $this->belongsTo(PlanOptionalItemCategory::class, 'optional_plan_id', 'id');
    }

    public function upcomingPayments()
    {
        return $this->hasMany(CustomerAgreementUpcomingPayment::class, 'customer_agreement_id', 'id');
    }
}
