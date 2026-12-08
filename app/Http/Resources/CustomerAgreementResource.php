<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CustomerAgreementResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "customerAgreementId" => $this->id,
            "state" => new StateResource($this->state),
            "stateCode" => $this->state_code,
            "agreementNumber" => $this->agreement_number,
            "agreementVersion" => $this->agreement_version,
            "agreementPurchaseDate" => $this->agreement_purchase_date,
            "firstName" => $this->first_name,
            "lastName" => $this->last_name,
            "phoneCountryCode" => $this->phone_country_code,
            "phoneNumber" => $this->phone_number,
            "emailAddress" => $this->email_address,
            "propertyAddress" => json_decode($this->property_address),
            "planPropertyType" => new PlanPropertyTypeResource($this->planPropertyType),
            "planPropertyTypeName" => $this->plan_property_type_name,
            "planPropertySize" => new PlanPropertySizeResource($this->planPropertySize),
            "planPropertySizeName" => $this->plan_property_size_name,
            "mainPlan" => new PlanOptionalItemCategoryResource($this->mainPlan),
            "mainPlanDetails" => json_decode($this->main_plan_details),
            "optionalPlan" => $this->optionalPlan ? new PlanOptionalItemCategoryResource($this->optionalPlan) : null,
            "optionalPlanDetails" => json_decode($this->optional_plan_details),
            "serviceFee" => $this->service_fee,
            "coverageTerm" => $this->coverage_term,
            "freeMonth" => $this->free_month,
            "waitingPeriod" => $this->waiting_period,
            "agreementStartDate" => $this->agreement_start_date,
            "agreementEndDate" => $this->agreement_end_date,
            "mailingAddress" => json_decode($this->mailing_address),
            "agreementPrice" => $this->agreement_price,
            "surchargeAmount" => $this->surcharge_amount,
            "totalAmount" => $this->total_amount,
            "paymentType" => $this->payment_type,
            "downPaymentAmount" => $this->down_payment_amount,
            "remainingAmount" => $this->remaining_amount,
            "paymentMethod" => $this->payment_method,
            "paymentInformation" => $this->payment_information,
            "dayOfMonthlyPayment" => $this->day_of_monthly_payment,
            "escrowDueDate" => $this->escrow_due_date,
            "upcomingPayments" => CustomerAgreementUpcomingPaymentResource::collection($this->upcomingPayments),
            "createdAt" => $this->created_at,
            "updatedAt" => $this->updated_at,
        ];
    }
}
