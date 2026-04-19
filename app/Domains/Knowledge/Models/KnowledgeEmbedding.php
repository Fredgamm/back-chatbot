<?php

namespace App\Domains\Knowledge\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KnowledgeEmbedding extends Model
{
    use HasFactory;

    protected $fillable = [
        'knowledge_chunk_id',
        'embedding',
        'embedding_json',
        'model',
        'dimensions',
        'generated_at',
    ];

    protected $casts = [
        'embedding'    => 'array',
        'embedding_json' => 'array',
        'dimensions'   => 'integer',
        'generated_at' => 'datetime',
    ];

    public function chunk(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(KnowledgeChunk::class, 'knowledge_chunk_id');
    }
}
