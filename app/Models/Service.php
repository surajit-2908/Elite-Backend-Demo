<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use HasFactory, HasUuid, SoftDeletes;

    protected $fillable = [
        'parent_service_id',
        'title',
        'description',
        'is_active',
    ];

    public function parent()
    {
        return $this->belongsTo(__CLASS__, 'parent_service_id', 'id');
    }
}
