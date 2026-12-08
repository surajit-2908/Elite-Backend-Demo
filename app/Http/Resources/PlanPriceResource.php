<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PlanPriceResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "planPriceId" => $this->id,
            "plan_optional_item_category" => new PlanOptionalItemCategoryResource($this->plan_optional_item_category),
            "plan_property_type" => new PlanPropertyTypeResource($this->plan_property_type),
            "plan_property_size" => new PlanPropertySizeResource($this->plan_property_size),
            "price" => $this->price,
        ];
    }
}
