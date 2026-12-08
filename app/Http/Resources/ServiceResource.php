<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "serviceId" => $this->id,
            "parentService" => new ServiceResource($this->parent),
            "title" => $this->title,
            "description" => $this->description,
            "isActive" => $this->isActive,
        ];
    }
}
