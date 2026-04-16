<?php

namespace App\Domains\Rule\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RuleAction extends Model
{
    use HasFactory;

    protected $fillable = [
        'rule_id',
        'type',
        'config',
        'order',
    ];

    protected $casts = [
        'config' => 'array',
        'order'  => 'integer',
    ];

    public function rule(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Rule::class);
    }
}
