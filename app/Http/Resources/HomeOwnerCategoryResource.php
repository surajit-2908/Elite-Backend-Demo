<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class HomeOwnerCategoryResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'homeOwnerCategoryId' => $this->id,
            'bannerImage' => ($this->banner_image && Storage::disk('s3')->exists($this->banner_image)) ? Storage::disk('s3')->url($this->banner_image) : null,
            'bannerImageAlternateText' => $this->banner_image_alternate_text,
            'title' => $this->title,
            'description' => $this->description,
            'metaTitle' => $this->meta_title,
            'metaDescription' => $this->meta_description,
        ];
    }
}
