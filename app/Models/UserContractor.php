<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserContractor extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        "user_id",
        "contractor_license_number",
        "contractor_license",
        "name_of_insurer",
        "insurer_policy_number",
        "insurer_policy",
    ];

    public function user()
    {
        return $this->belongsTo(User::class, "user_id", "id");
    }
}
