<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CustomerAgreementVersionResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "customerAgreementVersionId" => $this->id,
            "agreementNumber" => $this->agreement_number,
            "agreementVersion" => $this->agreement_version,
            "firstName" => $this->first_name,
            "lastName" => $this->last_name,
            "agreementStartDate" => $this->agreement_start_date,
            "agreementEndDate" => $this->agreement_end_date,
            "total_amount" => $this->total_amount,
            "createdAt" => $this->created_at,
            "updatedAt" => $this->updated_at,
        ];
    }
}
