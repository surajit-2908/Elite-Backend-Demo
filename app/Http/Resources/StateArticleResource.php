<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use JsonSerializable;

class StateArticleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'stateArticleId' => $this->id,
            'state' => new StateResource($this->state),
            'author' => new AuthorResource($this->author),
            'publishDate' => $this->publish_date,
            'bannerImage' => ($this->banner_image && Storage::disk('s3')->exists($this->banner_image)) ? Storage::disk('s3')->url($this->banner_image) : null,
            'bannerImageAlternateText' => $this->banner_image_alternate_text,
            'metaTitle' => $this->meta_title,
            'metaDescription' => $this->meta_description,
            'title' => $this->title,
            'description' => $this->description,
            'viewCount' => $this->view_count,
            'averageReadingTime' => $this->average_reading_time,
        ];
    }
}
