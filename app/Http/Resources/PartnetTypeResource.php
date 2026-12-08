<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PartnetTypeResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'partnerTypeId' => $this->id,
            'title' => $this->title,
            'slug' => strtolower(str_replace(' ', '-', $this->title)),
        ];
    }
}
