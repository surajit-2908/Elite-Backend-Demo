<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use JsonSerializable;

class UserResource extends JsonResource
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
            "userId" => $this->id,
            "profilePicture" => ($this->profile_picture && Storage::disk('s3')->exists($this->profile_picture)) ? Storage::disk('s3')->url($this->profile_picture) : asset('images/user-dummy.png'),
            "coverPicture" => ($this->cover_picture && Storage::disk('s3')->exists($this->cover_picture)) ? Storage::disk('s3')->url($this->cover_picture) : asset('images/no-image.png'),
            "firstName" => $this->first_name,
            "lastName" => $this->last_name,
            "emailAddress" => $this->email_address,
            "phoneCountryCode" => $this->phone_country_code,
            "phoneNumber" => $this->phone_number,
            "fcmToken" => $this->fcm_token,
            "role" => new RoleResource($this->role)
        ];
    }
}
