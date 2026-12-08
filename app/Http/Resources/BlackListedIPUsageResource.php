<?php

namespace App\Http\Resources;

use App\Models\BlacklistedIP;
use Illuminate\Http\Resources\Json\JsonResource;

class BlackListedIPUsageResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "ipAddress" => $this->ipAddress,
            "ipAddressUsage" => $this->ipAddressUsage,
            "isBlacklisted" => (boolean)BlacklistedIP::where('ip_address', $this->ipAddress)->first()
        ];
    }
}
