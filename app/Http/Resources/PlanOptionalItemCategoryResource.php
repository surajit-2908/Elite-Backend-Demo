<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PlanOptionalItemCategoryResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'planOptionalItemCategoryId' => $this->id,
            'planType' => $this->plan_type,
            'bannerDescription' => $this->banner_description,
            'bannerImage' => ($this->banner_image && Storage::disk('s3')->exists($this->banner_image)) ? Storage::disk('s3')->url($this->banner_image) : null,
            'title' => $this->title,
            'description' => $this->description,
            'metaTitle' => $this->meta_title,
            'metaDescription' => $this->meta_description,
            'isActive' => $this->is_active,
            'coveredItems' => PlanCoveredItemResource::collection($this->coveredItems)
        ];
    }
}
