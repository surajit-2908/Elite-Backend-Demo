<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeadPostingFilter extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        "ip_address",
        "frontend_payload",
        "validation_api_response",
        "vpn_api_response",
        "is_blocked",
        "manually_allowed_by",
        "manually_allowed_at",
    ];

    protected $casts = [
        "frontend_payload" => "object",
        "validation_api_response" => "object",
        "vpn_api_response" => "object",
        "is_blocked" => "boolean",
        "manually_allowed_at" => "date",
    ];

    public function manuallyAllowedBy()
    {
        return $this->belongsTo(User::class, 'manually_allowed_by', 'id');
    }
}
