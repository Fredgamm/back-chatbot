<?php

namespace App\Domains\Analytics\Models;

use App\Domains\Bot\Models\Bot;
use App\Domains\Site\Models\Site;
use App\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversationStat extends Model
{
    use HasFactory;

    protected static function boot(): void
    {
        parent::boot();

        static::addGlobalScope(new TenantScope);
    }

    protected $fillable = [
        'bot_id',
        'site_id',
        'stat_date',
        'total_conversations',
        'active_conversations',
        'closed_conversations',
        'total_messages',
        'avg_messages_per_conversation',
        'avg_duration_seconds',
        'intent_breakdown',
    ];

    protected $casts = [
        'stat_date' => 'date',
        'total_conversations' => 'integer',
        'active_conversations' => 'integer',
        'closed_conversations' => 'integer',
        'total_messages' => 'integer',
        'avg_messages_per_conversation' => 'integer',
        'avg_duration_seconds' => 'integer',
        'intent_breakdown' => 'array',
    ];

    public function bot(): BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
