<?php

namespace App\Jobs;

use App\Domains\Site\Models\Site;
use App\Domains\Site\Services\SiteScanService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ScanSiteJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 2;
    public int $timeout = 300;

    public function __construct(
        public readonly int $siteId,
    ) {}

    public function handle(SiteScanService $scanService): void
    {
        $site = Site::findOrFail($this->siteId);

        $site->update(['sync_status' => 'scanning']);

        try {
            $scanService->scan($site);
            $site->update([
                'sync_status'    => 'completed',
                'last_synced_at' => now(),
            ]);
        } catch (\Exception $e) {
            $site->update(['sync_status' => 'failed']);
            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('ScanSiteJob failed', [
            'site_id' => $this->siteId,
            'error'   => $exception->getMessage(),
        ]);
    }
}
