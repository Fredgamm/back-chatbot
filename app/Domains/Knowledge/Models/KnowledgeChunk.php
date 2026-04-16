<?php

namespace App\Domains\Knowledge\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KnowledgeChunk extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'knowledge_document_id',
        'content',
        'content_clean',
        'chunk_index',
        'token_count',
        'language',
        'metadata',
        'is_embedded',
    ];

    protected $casts = [
        'metadata'    => 'array',
        'is_embedded' => 'boolean',
        'chunk_index' => 'integer',
        'token_count' => 'integer',
    ];

    public function document(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(KnowledgeDocument::class, 'knowledge_document_id');
    }

    public function embedding(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(KnowledgeEmbedding::class);
    }

    public function scopeEmbedded(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('is_embedded', true);
    }

    public function scopePending(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('is_embedded', false);
    }
}
