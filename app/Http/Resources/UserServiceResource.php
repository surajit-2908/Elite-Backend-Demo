<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserServiceResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "serviceId" => $this->id,
            "parentService" => new UserServiceResource($this->parent),
            "title" => $this->title,
            "description" => $this->description,
        ];
    }
}
