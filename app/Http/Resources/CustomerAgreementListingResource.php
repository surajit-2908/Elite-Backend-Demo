<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CustomerAgreementListingResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "agreementNumber" => $this->agreement_number,
        ];
    }
}
