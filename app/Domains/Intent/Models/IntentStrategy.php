<?php

namespace App\Domains\Intent\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IntentStrategy extends Model
{
    use HasFactory;

    protected $fillable = [
        'intent_id',
        'state',
        'response_type',
        'response_template',
        'action_type',
        'action_config',
        'priority',
    ];

    protected $casts = [
        'action_config' => 'array',
        'priority'      => 'integer',
    ];

    public function intent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Intent::class);
    }
}
