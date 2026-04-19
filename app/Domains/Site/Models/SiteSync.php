<?php

namespace App\Domains\Site\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSync extends Model
{
    protected $fillable = [
        'site_id',
        'status',
        'pages_scanned',
        'pages_updated',
        'pages_failed',
        'error',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'started_at'   => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function site(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
