<?php

namespace App\Domains\Lead\Models;

use App\Domains\Bot\Models\Bot;
use App\Domains\Conversation\Models\Conversation;
use App\Domains\Site\Models\Site;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'conversation_id',
        'bot_id',
        'site_id',
        'status',
        'email',
        'phone',
        'first_name',
        'last_name',
        'message',
        'source',
        'fields',
        'exported_at',
    ];

    protected $casts = [
        'fields'      => 'array',
        'exported_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    const STATUS_NEW       = 'new';
    const STATUS_CONTACTED = 'contacted';
    const STATUS_QUALIFIED = 'qualified';
    const STATUS_LOST      = 'lost';
    const STATUS_CONVERTED = 'converted';

    public function conversation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function bot(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function site(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function notes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LeadNote::class);
    }

    public function leadFields(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LeadField::class);
    }

    public function statusHistory(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LeadStatusHistory::class)->orderBy('changed_at');
    }

    public function updateStatus(string $newStatus, ?string $reason = null): void
    {
        $this->statusHistory()->create([
            'from_status' => $this->status,
            'to_status'   => $newStatus,
            'reason'      => $reason,
            'changed_at'  => now(),
        ]);

        $this->update(['status' => $newStatus]);
    }

    public function scopeNew(\Illuminate\Database\Eloquent\Builder $q): \Illuminate\Database\Eloquent\Builder
    {
        return $q->where('status', self::STATUS_NEW);
    }
}
