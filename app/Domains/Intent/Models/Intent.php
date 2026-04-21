<?php

namespace App\Domains\Intent\Models;

use App\Domains\Bot\Models\Bot;
use App\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Intent extends Model
{
    use HasFactory;

    protected static function boot(): void
    {
        parent::boot();

        static::addGlobalScope(new TenantScope);
    }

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
        'priority' => 'integer',
    ];

    public function bot(): BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function patterns(): HasMany
    {
        return $this->hasMany(IntentPattern::class);
    }

    public function strategies(): HasMany
    {
        return $this->hasMany(IntentStrategy::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderByDesc('priority');
    }
}
