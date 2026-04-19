<?php

namespace App\Domains\Support\Models;

use App\Domains\Bot\Models\Bot;
use App\Domains\Conversation\Models\Conversation;
use App\Domains\Site\Models\Site;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupportTicket extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'ticket_number', 'bot_id', 'site_id', 'conversation_id',
        'name', 'email', 'message', 'attachments', 'status',
        'admin_notes', 'notified_at', 'resolved_at',
    ];

    protected $casts = [
        'attachments'  => 'array',
        'notified_at'  => 'datetime',
        'resolved_at'  => 'datetime',
    ];

    const STATUS_OPEN        = 'open';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_RESOLVED    = 'resolved';
    const STATUS_CLOSED      = 'closed';

    public static function generateTicketNumber(): string
    {
        $year    = now()->year;
        $lastSeq = static::whereYear('created_at', $year)->max('id') ?? 0;
        return 'TKT-' . $year . '-' . str_pad($lastSeq + 1, 5, '0', STR_PAD_LEFT);
    }

    public function bot(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function site(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function conversation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function scopeOpen($q)        { return $q->where('status', self::STATUS_OPEN); }
    public function scopeInProgress($q)  { return $q->where('status', self::STATUS_IN_PROGRESS); }
    public function scopeResolved($q)    { return $q->where('status', self::STATUS_RESOLVED); }
}
