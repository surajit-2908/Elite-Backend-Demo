<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlacklistedIP extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'ip_address',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean'
    ];
}
