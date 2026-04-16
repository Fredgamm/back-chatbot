<?php

namespace App\Domains\Lead\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeadField extends Model
{
    use HasFactory;

    protected $fillable = [
        'lead_id',
        'key',
        'value',
        'label',
        'source',
    ];

    public function lead(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
}
