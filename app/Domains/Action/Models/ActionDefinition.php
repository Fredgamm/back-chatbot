<?php

namespace App\Domains\Action\Models;

use App\Domains\Bot\Models\Bot;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActionDefinition extends Model
{
    use HasFactory;

    protected $fillable = [
        'bot_id',
        'name',
        'label',
        'description',
        'type',
        'config_schema',
        'is_active',
    ];

    protected $casts = [
        'config_schema' => 'array',
        'is_active'     => 'boolean',
    ];

    public function bot(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function executions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ActionExecution::class);
    }
}
