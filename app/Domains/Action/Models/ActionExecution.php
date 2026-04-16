<?php

namespace App\Domains\Action\Models;

use App\Domains\Conversation\Models\Conversation;
use App\Domains\Message\Models\Message;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActionExecution extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'conversation_id',
        'message_id',
        'action_definition_id',
        'action_type',
        'status',
        'payload',
        'executed_at',
    ];

    protected $casts = [
        'payload'     => 'array',
        'executed_at' => 'datetime',
    ];

    public function conversation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function message(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function definition(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ActionDefinition::class, 'action_definition_id');
    }

    public function results(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ActionResult::class);
    }
}
