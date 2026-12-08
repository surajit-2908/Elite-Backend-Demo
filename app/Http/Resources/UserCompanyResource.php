<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserCompanyResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "companyName" => $this->company_name,
            "einNumber" => $this->ein_number,
            "companyAddress" => $this->company_address,
            "apartmentFloor" => $this->apartment_floor,
            "zipCode" => $this->zip_code,
            "city" => $this->city,
            "state" => $this->state,
        ];
    }
}
