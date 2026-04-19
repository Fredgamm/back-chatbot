<?php

namespace App\Jobs;

use App\Core\AI\AIClient;
use App\Domains\Knowledge\Models\KnowledgeChunk;
use App\Domains\Knowledge\Models\KnowledgeEmbedding;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class GenerateEmbeddingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 60;

    public function __construct(
        public readonly int $chunkId,
    ) {}

    public function handle(AIClient $aiClient): void
    {
        $chunk = KnowledgeChunk::findOrFail($this->chunkId);
        $document = $chunk->document;

        if ($chunk->is_embedded) {
            return;
        }

        $embedding = $aiClient->embed($chunk->content_clean);

        $payload = [
            'model'        => config('openai.embedding_model'),
            'dimensions'   => count($embedding),
            'generated_at' => now(),
        ];

        if (Schema::hasColumn('knowledge_embeddings', 'embedding')) {
            $payload['embedding'] = $embedding;
        } else {
            $payload['embedding_json'] = $embedding;
        }

        KnowledgeEmbedding::updateOrCreate(
            ['knowledge_chunk_id' => $chunk->id],
            $payload
        );

        $chunk->update(['is_embedded' => true]);

        $hasPendingChunks = $document->chunks()->where('is_embedded', false)->exists();
        if (!$hasPendingChunks) {
            $document->update(['status' => 'embedded']);
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('GenerateEmbeddingJob failed', [
            'chunk_id' => $this->chunkId,
            'error'    => $exception->getMessage(),
        ]);
    }
}
