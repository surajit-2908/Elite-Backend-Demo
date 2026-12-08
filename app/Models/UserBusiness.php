<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserBusiness extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        "user_id",
        "business_email_address",
        "business_phone_number_country_code",
        "business_phone_number",
    ];

    public function user()
    {
        return $this->belongsTo(User::class, "user_id", "id");
    }
}
