<?php

namespace App\Domains\Message\Models;

use App\Domains\Conversation\Models\Conversation;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory, HasUuids;

    /**
     * Keep bigint auto-increment primary key (id) and generate UUID on uuid column.
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    // Rôles possibles d'un message
    const ROLE_USER      = 'user';
    const ROLE_ASSISTANT = 'assistant';
    const ROLE_SYSTEM    = 'system';

    protected $fillable = [
        'conversation_id',
        'role',
        'content',
        'status',
        'intent_detected',
        'ai_model',
        'prompt_tokens',
        'completion_tokens',
        'latency_ms',
        'error',
        'meta',
    ];

    protected $casts = [
        'prompt_tokens'     => 'integer',
        'completion_tokens' => 'integer',
        'latency_ms'        => 'integer',
        'meta'              => 'array',
    ];

    public function conversation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sourceReferences(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MessageSourceReference::class);
    }

    public function isFromUser(): bool
    {
        return $this->role === self::ROLE_USER;
    }

    public function isFromAssistant(): bool
    {
        return $this->role === self::ROLE_ASSISTANT;
    }
}
