<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class APIKeyName extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        "title",
        "api_key"
    ];
}
