<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class HomeOwnerCategory extends Model
{
    use HasFactory, SoftDeletes, HasUuid;

    protected $fillable = [
        'banner_image',
        'title',
        'description',
        'meta_title',
        'meta_description',
    ];

    public function articles()
    {
        return $this->belongsToMany(Author::class, 'home_owner_article_category_pivot', 'home_owner_category_id', 'home_owner_article_id');
    }
}
