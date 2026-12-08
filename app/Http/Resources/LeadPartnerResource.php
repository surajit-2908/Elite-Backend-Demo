<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class LeadPartnerResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "leadPartnerId" => $this->id,
            "title" => $this->title,
            "utmSource" => $this->utm_source,
            "type" => $this->type,
            "phoneNumber" => $this->phone_number,
            "is24HourOpen" => ($this->opening_time === "00:00:00" && $this->closing_time === "23:59:59"),
            "openingTime" => $this->opening_time,
            "closingTime" => $this->closing_time,
            "apiKey" => $this->api_key,
            "scripts" => $this->scripts,
            "cpl" => $this->cpl,
            "data" => json_decode($this->data),
            "url" => $this->url,
            "thirdPartyWebhookUrl" => $this->third_party_webhook_url,
        ];
    }
}
