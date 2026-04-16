<?php

namespace App\Domains\Analytics\Models;

use App\Domains\Bot\Models\Bot;
use App\Domains\Conversation\Models\Conversation;
use App\Domains\Message\Models\Message;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RetrievalLog extends Model
{
    use HasFactory;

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
        'top_score'           => 'float',
        'min_score_threshold' => 'float',
        'chunk_ids'           => 'array',
        'chunks_returned'     => 'integer',
        'latency_ms'          => 'integer',
    ];

    public function bot(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function conversation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function message(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Message::class);
    }
}
