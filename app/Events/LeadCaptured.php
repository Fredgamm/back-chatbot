<?php

namespace App\Events;

use App\Domains\Conversation\Models\Conversation;
use App\Domains\Lead\Models\Lead;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LeadCaptured
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Lead         $lead,
        public readonly Conversation $conversation,
    ) {}
}
