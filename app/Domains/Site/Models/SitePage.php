<?php

namespace App\Domains\Site\Models;

use Illuminate\Database\Eloquent\Model;

class SitePage extends Model
{
    protected $fillable = [
        'site_id',
        'wp_post_id',
        'type',
        'title',
        'slug',
        'url',
        'content_raw',
        'wp_updated_at',
        'meta',
    ];

    protected $casts = [
        'wp_updated_at' => 'datetime',
        'meta'          => 'array',
    ];

    public function site(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
