<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeadPartner extends Model
{
    use HasFactory, HasUuid, SoftDeletes;

    protected $fillable = [
        "title",
        "utm_source",
        "type",
        "phone_number",
        "opening_time",
        "closing_time",
        "phone_number",
        "api_key",
        "scripts",
        "cpl",
        "data",
        "url",
        "third_party_webhook_url",
    ];
}
