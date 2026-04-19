<?php

namespace App\Domains\Conversation\Models;

use App\Domains\Bot\Models\Bot;
use App\Domains\Lead\Models\Lead;
use App\Domains\Message\Models\Message;
use App\Domains\Site\Models\Site;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Conversation extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * Keep bigint auto-increment primary key (id) and generate UUID on uuid column.
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected $fillable = [
        'bot_id',
        'site_id',
        'visitor_id',
        'status',
        'origin_url',
        'origin_page_title',
        'language',
        'context',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'context'    => 'array',
        'started_at' => 'datetime',
        'ended_at'   => 'datetime',
    ];

    public function bot(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function site(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function messages(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at');
    }

    public function lead(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Lead::class);
    }

    public function session(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ConversationSession::class);
    }

    public function scopeActive(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', 'active');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
