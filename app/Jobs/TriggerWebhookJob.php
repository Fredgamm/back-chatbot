<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TriggerWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 30;

    public function __construct(
        public readonly array $config,
        public readonly int   $actionExecutionId,
    ) {}

    public function handle(): void
    {
        $url     = $this->config['url'] ?? null;
        $method  = strtoupper($this->config['method'] ?? 'POST');
        $payload = $this->config['payload'] ?? [];
        $headers = $this->config['headers'] ?? [];

        if (!$url) {
            return;
        }

        $response = Http::withHeaders($headers)
            ->timeout(15)
            ->{strtolower($method)}($url, $payload);

        \App\Domains\Action\Models\ActionExecution::find($this->actionExecutionId)
            ?->results()
            ?->create([
                'status'      => $response->successful() ? 'success' : 'failed',
                'response'    => ['status_code' => $response->status(), 'body' => $response->body()],
                'recorded_at' => now(),
            ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('TriggerWebhookJob failed', [
            'action_execution_id' => $this->actionExecutionId,
            'error'               => $exception->getMessage(),
        ]);
    }
}
