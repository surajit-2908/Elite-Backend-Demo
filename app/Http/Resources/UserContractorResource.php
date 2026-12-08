<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class UserContractorResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "contractorLicenseNumber" => $this->contractor_license_number,
            "contractorLicense" => ($this->contractor_license && Storage::disk('s3')->exists($this->contractor_license)) ? Storage::disk('s3')->url($this->contractor_license) : null,
            "nameOfInsurer" => $this->name_of_insurer,
            "insurerPolicyNumber" => $this->insurer_policy_number,
            "insurerPolicy" => ($this->insurer_policy && Storage::disk('s3')->exists($this->insurer_policy)) ? Storage::disk('s3')->url($this->insurer_policy) : null,
        ];
    }
}
