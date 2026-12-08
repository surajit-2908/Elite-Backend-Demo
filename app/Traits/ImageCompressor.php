<?php

namespace App\Traits;

use Intervention\Image\Facades\Image;

trait ImageCompressor
{
    public function compressImage($imageUrl, $height, $width)
    {
        return Image::make($imageUrl)->resize($width, $height)->encode('png')->__toString();
    }
}
