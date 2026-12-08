<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class AuthorResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "authorId" => $this->id,
            "profilePicture" => ($this->profile_picture && Storage::disk('s3')->exists($this->profile_picture)) ? Storage::disk('s3')->url($this->profile_picture) : asset('images/user-dummy.png'),
            "fullName" => $this->full_name,
            "designation" => $this->designation,
            "description" => $this->description,
            "linkedinUrl" => $this->linkedin_url,
        ];
    }
}
