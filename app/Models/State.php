<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class State extends Model
{
    use HasFactory, SoftDeletes, HasUuid;

    protected $fillable = [
        'abbreviation',
        'title',
        'license_number',
        'type',
        'site_url',
        'meta_title',
        'meta_description',
        'service_agreement_details',
        'show_article',
        'is_active',
    ];

    protected $casts = [
        'show_article' => 'boolean',
        'is_active' => 'boolean',
    ];
}
