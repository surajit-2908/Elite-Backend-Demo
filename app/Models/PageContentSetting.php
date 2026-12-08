<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PageContentSetting extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'page_name',
        'page_content',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
