<?php

namespace App\Domains\Rule\Models;

use App\Domains\Bot\Models\Bot;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    use HasFactory;

    protected $fillable = [
        'rule_group_id',
        'bot_id',
        'type',
        'name',
        'instruction',
        'priority',
        'is_active',
        'conditions',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'priority'   => 'integer',
        'conditions' => 'array',
    ];

    public function bot(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function group(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(RuleGroup::class, 'rule_group_id');
    }

    public function ruleConditions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RuleCondition::class);
    }

    public function ruleActions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RuleAction::class);
    }

    public function scopeActive(\Illuminate\Database\Eloquent\Builder $q): \Illuminate\Database\Eloquent\Builder
    {
        return $q->where('is_active', true)->orderByDesc('priority');
    }
}
