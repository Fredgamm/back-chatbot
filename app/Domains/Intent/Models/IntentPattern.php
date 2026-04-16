<?php

namespace App\Domains\Intent\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IntentPattern extends Model
{
    use HasFactory;

    protected $fillable = [
        'intent_id',
        'type',
        'pattern',
        'confidence_threshold',
        'language',
        'is_active',
    ];

    protected $casts = [
        'confidence_threshold' => 'float',
        'is_active'            => 'boolean',
    ];

    public function intent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Intent::class);
    }
}
