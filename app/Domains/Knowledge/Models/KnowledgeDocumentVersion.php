<?php

namespace App\Domains\Knowledge\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KnowledgeDocumentVersion extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'knowledge_document_id',
        'version_number',
        'content_raw',
        'content_clean',
        'change_reason',
        'changed_by',
        'created_at',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'created_at'     => 'datetime',
    ];

    public function document(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(KnowledgeDocument::class, 'knowledge_document_id');
    }
}
