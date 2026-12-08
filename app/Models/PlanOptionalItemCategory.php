<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlanOptionalItemCategory extends Model
{
    use HasFactory, SoftDeletes, HasUuid;

    protected $fillable = [
        'plan_type',
        'banner_image',
        'banner_description',
        'title',
        'description',
        'meta_title',
        'meta_description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean'
    ];

    public function coveredItems()
    {
        return $this->belongsToMany(PlanCoveredItem::class, 'plan_covered_item_pivot', 'plan_optional_item_category_id', 'plan_covered_item_id')->orderBy('title', 'asc');
    }
}
