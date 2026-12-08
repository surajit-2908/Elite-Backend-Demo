<?php

namespace App\Http\Resources;

use App\Models\APIKeyName;
use Illuminate\Http\Resources\Json\JsonResource;

class LeadPostingFilterResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "leadPostingFilterId" => $this->id,
            "ipAddress" => $this->ip_address,
            "referralName" => $this->getReferralName(),
            "frontendPayload" => $this->frontend_payload,
            "validationApiResponse" => $this->validation_api_response,
            "vpnApiResponse" => $this->vpn_api_response,
            "isBlocked" => $this->is_blocked,
            "manuallyAllowedBy" => new UserResource($this->manuallyAllowedBy),
            "manuallyAllowedAt" => $this->manually_allowed_at,
            "requestedAt" => $this->created_at,
        ];
    }

    private function getReferralName()
    {
        if (isset($this->frontend_payload->data->apikey)) {
            $api_key_name = APIKeyName::where('api_key', $this->frontend_payload->data->apikey)->first();
            if ($api_key_name) {
                return "{$api_key_name->title} ({$this->frontend_payload->data->apikey})";
            } else {
                return $this->frontend_payload->data->apikey;
            }
        } else {
            return null;
        }
    }
}
