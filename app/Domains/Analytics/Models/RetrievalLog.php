<?php

namespace App\Domains\Analytics\Models;

use App\Domains\Bot\Models\Bot;
use App\Domains\Conversation\Models\Conversation;
use App\Domains\Message\Models\Message;
use App\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RetrievalLog extends Model
{
    use HasFactory;

    protected static function boot(): void
    {
        parent::boot();

        static::addGlobalScope(new TenantScope);
    }

    protected $fillable = [
        'message_id',
        'conversation_id',
        'bot_id',
        'query',
        'embedding_model',
        'chunks_returned',
        'top_score',
        'min_score_threshold',
        'chunk_ids',
        'latency_ms',
    ];

    protected $casts = [
        'top_score' => 'float',
        'min_score_threshold' => 'float',
        'chunk_ids' => 'array',
        'chunks_returned' => 'integer',
        'latency_ms' => 'integer',
    ];

    public function bot(): BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }
}
