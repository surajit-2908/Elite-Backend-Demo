<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlanCoveredItem extends Model
{
    use HasFactory, HasUuid, SoftDeletes;

    protected $fillable = [
        'image',
        'image_thumbnail',
        'title',
        'description',
        'average_cost_for_repair',
        'average_cost_for_replacement',
        'coverage_highlights',
        'additional_information',
        'what_we_cover',
        'type_of_system_we_cover',
        'additional_information_for_what_we_cover',
        'not_covered',
        'following_system_types_not_covered',
        'additional_information_for_not_covered',
        'freon_coverage',
        'maximum_coverage',
        'standard_price',
        'custom_price',
        'maximum_coverage_increase_fee',
        'maximum_coverage_decrease_fee',
        'maximum_allowed_decrease',
        'maximum_allowed_increase',
        'item_removal_price',
        'item_type',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean'
    ];
}
