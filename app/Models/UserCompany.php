<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserCompany extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        "user_id",
        "company_name",
        "ein_number",
        "company_address",
        "apartment_floor",
        "zip_code",
        "city",
        "state",
    ];

    public function user()
    {
        return $this->belongsTo(User::class, "user_id", "id");
    }
}
