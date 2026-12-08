<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserBusinessResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "businessEmailAddress" => $this->business_email_address,
            "businessPhoneNumberCountryCode" => $this->business_phone_number_country_code,
            "businessPhoneNumber" => $this->business_phone_number,
        ];
    }
}
