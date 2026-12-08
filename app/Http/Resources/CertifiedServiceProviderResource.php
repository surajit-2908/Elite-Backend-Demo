<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CertifiedServiceProviderResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "realEstateProfessionalId" => $this->id,
            "firstName" => $this->first_name,
            "lastName" => $this->last_name,
            "emailAddress" => $this->email_address,
            "phoneCountryCode" => $this->phone_country_code,
            "phoneNumber" => $this->phone_number,
            "company" => new UserCompanyResource($this->company),
            "business" => new UserBusinessResource($this->business),
            "contractor" => new UserContractorResource($this->contractor),
            "states" => UserStateResource::collection($this->states),
            "titleAgencySettings" => isset(json_decode(json_encode($this->user_settings))->titleAgencySettings) ? json_decode(json_encode($this->user_settings))->titleAgencySettings : null,
        ];
    }
}
