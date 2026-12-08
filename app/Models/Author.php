<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Author extends Model
{
    use HasFactory, SoftDeletes, HasUuid;

    protected $fillable = [
        "profile_picture",
        "full_name",
        "designation",
        "linkedin_url",
        "description",
        "is_active",
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function homeOwnerArticles()
    {
        return $this->hasMany(HomeOwnerArticle::class, 'author_id', 'id');
    }

    public function stateArticles()
    {
        return $this->hasMany(StateArticle::class, 'author_id', 'id');
    }
}
