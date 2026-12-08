<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomeOwnerArticle extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        "author_id",
        "publish_date",
        "banner_image",
        "banner_image_thumbnail",
        "banner_image_alternate_text",
        "meta_title",
        "meta_description",
        "title",
        "description",
        "view_count",
        "average_reading_time",
    ];

    public function author()
    {
        return $this->belongsTo(Author::class, 'author_id', 'id');
    }

    public function categories()
    {
        return $this->belongsToMany(HomeOwnerCategory::class, 'home_owner_article_category_pivot', 'home_owner_article_id', 'home_owner_category_id');
    }
}
