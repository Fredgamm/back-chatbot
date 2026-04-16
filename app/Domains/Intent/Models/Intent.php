<?php

namespace App\Domains\Intent\Models;

use App\Domains\Bot\Models\Bot;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Intent extends Model
{
    use HasFactory;

    protected $fillable = [
        'bot_id',
        'name',
        'label',
        'description',
        'category',
        'language',
        'is_active',
        'priority',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'priority'  => 'integer',
    ];

    public function bot(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function patterns(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(IntentPattern::class);
    }

    public function strategies(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(IntentStrategy::class);
    }

    public function scopeActive(\Illuminate\Database\Eloquent\Builder $q): \Illuminate\Database\Eloquent\Builder
    {
        return $q->where('is_active', true)->orderByDesc('priority');
    }
}
