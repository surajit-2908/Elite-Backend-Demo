<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class RoleResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'roleId' => $this->id,
            'iconUrl' => ($this->icon && Storage::disk('s3')->exists($this->icon)) ? Storage::disk('s3')->url($this->icon) : asset('images/user-dummy.png'),
            'title' => $this->title,
            'description' => $this->description
        ];
    }
}
