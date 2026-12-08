<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StateArticleViewer extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'state_article_id',
        'ip_address',
        'reading_time',
    ];
}
