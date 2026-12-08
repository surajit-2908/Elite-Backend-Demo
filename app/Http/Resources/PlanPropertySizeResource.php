<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PlanPropertySizeResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'planPropertySizeId' => $this->id,
            'title' => $this->title,
        ];
    }
}
