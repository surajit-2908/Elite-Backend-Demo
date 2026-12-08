<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomeOwnerArticleViewer extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'home_owner_article_id',
        'ip_address',
        'reading_time',
    ];
}
