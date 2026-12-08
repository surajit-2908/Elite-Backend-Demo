<?php

namespace App\Http\Resources;

use App\Models\HomeOwnerArticle;
use App\Traits\ImageCompressor;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class HomeOwnerArticleResource extends JsonResource
{
    use ImageCompressor;

    public function toArray($request)
    {
        return [
            'homeOwnerArticleId' => $this->id,
            'author' => new AuthorResource($this->author),
            'categories' => HomeOwnerCategoryResource::collection($this->categories),
            'publishDate' => $this->publish_date,
            'bannerImage' => ($this->banner_image && Storage::disk('s3')->exists($this->banner_image)) ? Storage::disk('s3')->url($this->banner_image) : null,
            'bannerImageThumbnail' => ($this->banner_image_thumbnail && Storage::disk('s3')->exists($this->banner_image_thumbnail)) ? Storage::disk('s3')->url($this->banner_image_thumbnail) : $this->getBannerThumbnail(),
            'bannerImageAlternateText' => $this->banner_image_alternate_text,
            'metaTitle' => $this->meta_title,
            'metaDescription' => $this->meta_description,
            'title' => $this->title,
            'description' => $this->description,
            'viewCount' => $this->view_count,
            'averageReadingTime' => $this->average_reading_time,
        ];
    }

    private function getBannerThumbnail()
    {
        if (($this->banner_image && Storage::disk('s3')->exists($this->banner_image))) {
            $compressedImageStream = $this->compressImage(Storage::disk('s3')->url($this->banner_image), 256, 300);
            $fileName = \Illuminate\Support\Str::uuid()->toString();
            Storage::disk('s3')->put("home-owner/article/{$fileName}.png", $compressedImageStream, 'public');
            HomeOwnerArticle::where([
                'id' => $this->id,
            ])->update([
                "banner_image_thumbnail" => "home-owner/article/{$fileName}.png"
            ]);
            return Storage::disk('s3')->url("home-owner/article/{$fileName}.png");
        } else {
            return null;
        }
    }
}
