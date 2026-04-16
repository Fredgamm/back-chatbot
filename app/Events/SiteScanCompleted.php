<?php

namespace App\Events;

use App\Domains\Site\Models\Site;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SiteScanCompleted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Site $site,
        public readonly int  $pagesCount,
        public readonly int  $chunksCount,
    ) {}
}
