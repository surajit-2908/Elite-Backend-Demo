<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class EmailAddressUsageResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "emailAddress" => $this->emailAddress,
            "emailAddressUsage" => $this->emailAddressUsage
        ];
    }
}
