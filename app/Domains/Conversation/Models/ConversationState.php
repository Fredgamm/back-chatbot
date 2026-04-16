<?php

namespace App\Domains\Conversation\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConversationState extends Model
{
    use HasFactory;

    // États possibles du parcours conversationnel
    const STATE_GREETING      = 'greeting';
    const STATE_DISCOVERY     = 'discovery';
    const STATE_OBJECTION     = 'objection';
    const STATE_CLOSING       = 'closing';
    const STATE_LEAD_CAPTURE  = 'lead_capture';
    const STATE_HANDOFF       = 'handoff';
    const STATE_COMPLETED     = 'completed';

    protected $fillable = [
        'conversation_id',
        'state',
        'previous_state',
        'trigger',
        'meta',
        'entered_at',
        'exited_at',
    ];

    protected $casts = [
        'meta'       => 'array',
        'entered_at' => 'datetime',
        'exited_at'  => 'datetime',
    ];

    public function conversation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function isActive(): bool
    {
        return is_null($this->exited_at);
    }
}
