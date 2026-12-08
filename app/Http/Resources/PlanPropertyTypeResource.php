<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PlanPropertyTypeResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'planPropertyTypeId' => $this->id,
            'title' => $this->title,
        ];
    }
}
