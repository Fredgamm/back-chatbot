<?php

namespace App\Domains\Bot\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BotSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'bot_id',
        'ai_model',
        'temperature',
        'max_tokens',
        'system_prompt',
        'language',
        'allow_lead_capture',
        'allow_human_handoff',
        'support_email',
        'retrieval_top_k',
        'retrieval_min_score',
        'extra',
    ];

    protected $casts = [
        'temperature'         => 'float',
        'max_tokens'          => 'integer',
        'allow_lead_capture'  => 'boolean',
        'allow_human_handoff' => 'boolean',
        'retrieval_top_k'     => 'integer',
        'retrieval_min_score' => 'float',
        'extra'               => 'array',
    ];

    public function bot(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }
}
