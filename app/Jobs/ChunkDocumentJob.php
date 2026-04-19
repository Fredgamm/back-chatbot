<?php

namespace App\Jobs;

use App\Domains\Knowledge\Models\KnowledgeDocument;
use App\Support\Chunking\TextChunker;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ChunkDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 120;

    public function __construct(
        public readonly int $documentId,
    ) {}

    public function handle(TextChunker $chunker): void
    {
        $document = KnowledgeDocument::findOrFail($this->documentId);
        $document->chunks()->delete();

        $chunks = $chunker->chunk($document->content_clean ?? $document->content_raw);

        foreach ($chunks as $index => $chunkContent) {
            $chunk = $document->chunks()->create([
                'content'       => $chunkContent,
                'content_clean' => $chunkContent,
                'chunk_index'   => $index,
                'token_count'   => $chunker->estimateTokens($chunkContent),
                'language'      => $document->language,
                'metadata'      => ['source_document_id' => $document->id],
            ]);

            // Dispatcher l'embedding en queue
            GenerateEmbeddingJob::dispatch($chunk->id)
                ->onQueue('embeddings');
        }

        $document->update(['status' => 'chunked']);
    }
}
