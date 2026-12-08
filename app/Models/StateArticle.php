<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StateArticle extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        "state_id",
        "author_id",
        "publish_date",
        "banner_image",
        "banner_image_alternate_text",
        "meta_title",
        "meta_description",
        "title",
        "description",
        "view_count",
        "average_reading_time",
    ];

    public function state()
    {
        return $this->belongsTo(State::class, 'state_id', 'id');
    }

    public function author()
    {
        return $this->belongsTo(Author::class, 'author_id', 'id');
    }
}
