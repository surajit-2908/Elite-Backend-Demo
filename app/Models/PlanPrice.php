<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlanPrice extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        "plan_optional_item_category_id",
        "plan_property_type_id",
        "plan_property_size_id",
        "price",
    ];

    public function plan_property_type()
    {
        return $this->belongsTo(PlanPropertyType::class, "plan_property_type_id", "id");
    }

    public function plan_property_size()
    {
        return $this->belongsTo(PlanPropertySize::class, "plan_property_size_id", "id");
    }

    public function plan_optional_item_category()
    {
        return $this->belongsTo(PlanOptionalItemCategory::class, "plan_optional_item_category_id", "id");
    }
}
