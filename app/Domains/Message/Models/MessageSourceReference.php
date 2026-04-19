<?php

namespace App\Domains\Message\Models;

use App\Domains\Knowledge\Models\KnowledgeChunk;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MessageSourceReference extends Model
{
    use HasFactory;

    protected $fillable = [
        'message_id',
        'knowledge_chunk_id',
        'score',
    ];

    protected $casts = [
        'score' => 'float',
    ];

    public function message(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Message::class, 'message_id');
    }

    public function knowledgeChunk(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(KnowledgeChunk::class, 'knowledge_chunk_id');
    }
}
