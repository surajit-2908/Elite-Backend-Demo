<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BlacklistedIPResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "ipId" => $this->id,
            "ipAddress" => $this->ip_address,
            "isActive" => $this->is_active
        ];
    }
}
