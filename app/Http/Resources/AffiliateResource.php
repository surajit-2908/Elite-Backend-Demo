<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AffiliateResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "affiliateId" => $this->id,
            "firstName" => $this->first_name,
            "lastName" => $this->last_name,
            "emailAddress" => $this->email_address,
            "phoneCountryCode" => $this->phone_country_code,
            "phoneNumber" => $this->phone_number,
            "company" => new UserCompanyResource($this->company),
            "business" => new UserBusinessResource($this->business),
            "affiliateSettings" => isset(json_decode(json_encode($this->user_settings))->affiliateSettings) ? json_decode(json_encode($this->user_settings))->affiliateSettings : null,
        ];
    }
}
