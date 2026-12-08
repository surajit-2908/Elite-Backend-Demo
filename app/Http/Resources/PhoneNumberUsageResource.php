<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PhoneNumberUsageResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "phoneNumber" => $this->phoneNumber,
            "phoneNumberUsage" => $this->phoneNumberUsage
        ];
    }
}
