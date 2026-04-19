<?php

namespace App\Jobs;

use App\Core\AI\AIClient;
use App\Core\AI\AIPayload;
use App\Domains\Knowledge\Models\KnowledgeDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ReformulateDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 2;
    public int $timeout = 90;

    private const MODEL       = 'gpt-4o-mini';
    private const MAX_INPUT   = 4000;
    private const MAX_TOKENS  = 600;
    private const MIN_LENGTH  = 400; // docs plus courts → pas de reformulation

    private const SYSTEM_PROMPT = <<<PROMPT
Tu es un assistant qui transforme le contenu brut d'une page web en fiche de connaissance concise pour un chatbot.
- Conserve les infos clés : prix, délais, étapes, conditions
- Format : texte structuré court, sans HTML ni markdown
- Langue : celle du contenu source
- N'invente rien
PROMPT;

    public function __construct(
        public readonly int $documentId,
    ) {}

    public function handle(AIClient $aiClient): void
    {
        $document = KnowledgeDocument::findOrFail($this->documentId);

        $rawText = trim($document->content_raw ?? '');

        if (!$rawText) {
            Log::warning('ReformulateDocumentJob: empty content_raw', ['doc_id' => $this->documentId]);
            ChunkDocumentJob::dispatch($this->documentId)->onQueue('default');
            return;
        }

        // Contenu court ou déjà structuré → pas besoin de reformulation GPT
        if (mb_strlen($rawText) < self::MIN_LENGTH) {
            $document->update(['content_clean' => $rawText, 'status' => 'reformulated']);
            ChunkDocumentJob::dispatch($this->documentId)->onQueue('default');
            return;
        }

        if (mb_strlen($rawText) > self::MAX_INPUT) {
            $rawText = mb_substr($rawText, 0, self::MAX_INPUT) . "\n[tronqué]";
        }

        try {
            $payload = new AIPayload(
                systemPrompt: self::SYSTEM_PROMPT,
                messages: [
                    ['role' => 'user', 'content' => "Titre : {$document->title}\n\n{$rawText}"],
                ],
                maxTokens: self::MAX_TOKENS,
                model: self::MODEL,
            );

            $response = $aiClient->chat($payload);
            $clean    = trim($response->content);

            $document->update([
                'content_clean' => $clean,
                'status'        => 'reformulated',
            ]);

            Log::info('ReformulateDocumentJob: done', [
                'doc_id'      => $this->documentId,
                'tokens_used' => $response->promptTokens + $response->completionTokens,
            ]);
        } catch (\Exception $e) {
            Log::error('ReformulateDocumentJob: GPT failed, falling back to raw', [
                'doc_id' => $this->documentId,
                'error'  => $e->getMessage(),
            ]);
            // Fallback : utiliser content_raw directement
            $document->update(['content_clean' => $document->content_raw]);
        }

        ChunkDocumentJob::dispatch($this->documentId)->onQueue('default');
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('ReformulateDocumentJob failed', [
            'doc_id' => $this->documentId,
            'error'  => $exception->getMessage(),
        ]);
        // En cas d'échec total, on chunk quand même avec le contenu brut
        ChunkDocumentJob::dispatch($this->documentId)->onQueue('default');
    }
}
