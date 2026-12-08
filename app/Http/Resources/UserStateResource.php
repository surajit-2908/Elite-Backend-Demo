<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserStateResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "stateId" => $this->id,
            "abbreviation" => $this->abbreviation,
            "title" => $this->title,
            "licenseNumber" => $this->license_number,
            "additionalCost" => $this->additional_cost,
            "salesTax" => $this->sales_tax,
            "type" => $this->type,
            "siteUrl" => $this->site_url,
            "metaTitle" => $this->meta_title,
            "metaDescription" => $this->meta_description,
            "serviceAgreementDetails" => $this->service_agreement_details,
            "showArticle" => $this->show_article,
            "isActive" => $this->is_active,
        ];
    }
}
