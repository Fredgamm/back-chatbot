<?php

namespace App\Http\Controllers\AdminApi;

use App\Domains\Bot\Models\Bot;
use App\Domains\Knowledge\Models\KnowledgeDocument;
use App\Domains\Knowledge\Models\KnowledgeSource;
use App\Domains\Site\Models\Site;
use App\Http\Controllers\Controller;
use App\Jobs\ChunkDocumentJob;
use App\Jobs\GenerateEmbeddingJob;
use App\Jobs\ReformulateDocumentJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KnowledgeController extends Controller
{
    private function authorizeSource(KnowledgeSource $source): void
    {
        $bot = $source->bot;
        if ($bot && $bot->user_id !== null && $bot->user_id !== auth()->id()) {
            abort(403, 'Accès non autorisé.');
        }
    }

    private function resolveBotId(string|int|null $botInput): ?int
    {
        if ($botInput === null || $botInput === '') {
            return null;
        }

        $raw = trim((string) $botInput);
        if ($raw === '') {
            return null;
        }

        if (ctype_digit($raw)) {
            return (int) $raw;
        }

        return Bot::query()->where('uuid', $raw)->value('id');
    }

    public function index(Request $request): JsonResponse
    {
        $query = KnowledgeSource::with(['bot:id,name,uuid'])
            ->whereHas('bot', fn($q) => $q->where('user_id', auth()->id()))
            ->withCount([
                'documents',
                'documents as documents_pending_count' => fn($q) => $q->where('status', 'pending'),
                'documents as documents_chunked_count' => fn($q) => $q->where('status', 'chunked'),
                'documents as documents_embedded_count' => fn($q) => $q->where('status', 'embedded'),
                'documents as documents_failed_count' => fn($q) => $q->where('status', 'failed'),
            ])
            ->withMax('documents', 'source_updated_at')
            ->withMax('documents', 'updated_at');

        if ($request->filled('bot_id')) {
            $rawBotId = trim((string) $request->input('bot_id'));
            if (ctype_digit($rawBotId)) {
                $query->where('bot_id', (int) $rawBotId);
            } else {
                $botId = Bot::query()->where('uuid', $rawBotId)->value('id');
                if ($botId) {
                    $query->where('bot_id', $botId);
                } else {
                    $query->whereRaw('1 = 0');
                }
            }
        }

        if ($request->filled('site_uuid')) {
            $siteId = Site::query()->where('uuid', $request->string('site_uuid'))->value('id');
            if ($siteId) {
                $query->where('site_id', $siteId);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($request->filled('site_id')) {
            $rawSiteId = trim((string) $request->input('site_id'));
            if (ctype_digit($rawSiteId)) {
                $query->where('site_id', (int) $rawSiteId);
            } else {
                $siteId = Site::query()->where('uuid', $rawSiteId)->value('id');
                if ($siteId) {
                    $query->where('site_id', $siteId);
                } else {
                    $query->whereRaw('1 = 0');
                }
            }
        }

        $sources = $query->get();

        return response()->json(['data' => $sources]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bot_id'      => 'required',
            'site_id'     => 'nullable|exists:sites,id',
            'type'        => 'required|in:wordpress_page,wordpress_post,manual,faq,rule',
            'name'        => 'required|string|max:255',
            'url'         => 'nullable|url',
            'external_id' => 'nullable|string',
        ]);

        $resolvedBotId = $this->resolveBotId($data['bot_id'] ?? null);
        if (!$resolvedBotId) {
            return response()->json(['message' => 'bot_id invalide (id numerique ou uuid attendu).'], 422);
        }

        $bot = Bot::where('id', $resolvedBotId)->where('user_id', auth()->id())->first();
        if (!$bot) {
            abort(403, 'Accès non autorisé.');
        }

        $source = KnowledgeSource::create([
            'uuid'        => Str::uuid(),
            'bot_id'      => $resolvedBotId,
            'site_id'     => $data['site_id'] ?? null,
            'type'        => $data['type'],
            'name'        => $data['name'],
            'url'         => $data['url'] ?? null,
            'external_id' => $data['external_id'] ?? null,
            'is_active'   => true,
        ]);

        return response()->json(['data' => $source], 201);
    }

    public function show(KnowledgeSource $source): JsonResponse
    {
        $this->authorizeSource($source);

        return response()->json([
            'data' => $source->load(['documents' => fn($q) => $q->select('id', 'knowledge_source_id', 'title', 'status', 'language', 'created_at')]),
        ]);
    }

    public function update(Request $request, KnowledgeSource $source): JsonResponse
    {
        $this->authorizeSource($source);

        $data = $request->validate([
            'name'      => 'sometimes|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);

        $source->update(array_filter($data, fn($v) => !is_null($v)));

        return response()->json(['data' => $source->fresh()]);
    }

    public function destroy(KnowledgeSource $source): JsonResponse
    {
        $this->authorizeSource($source);

        $source->delete();

        return response()->json(['message' => 'Source supprimee.']);
    }

    public function storeDocument(Request $request): JsonResponse
    {
        $data = $request->validate([
            'knowledge_source_id'   => 'nullable',
            'knowledge_source_uuid' => 'nullable|uuid',
            'title'                 => 'nullable|string|max:255',
            'content_raw'           => 'required|string',
            'language'              => 'nullable|string|max:10',
        ]);

        $sourceId = null;

        if (!empty($data['knowledge_source_uuid'])) {
            $sourceId = KnowledgeSource::query()->where('uuid', $data['knowledge_source_uuid'])->value('id');
        } elseif (!empty($data['knowledge_source_id'])) {
            $rawSourceId = trim((string) $data['knowledge_source_id']);
            if (ctype_digit($rawSourceId)) {
                $sourceId = (int) $rawSourceId;
            } else {
                $sourceId = KnowledgeSource::query()->where('uuid', $rawSourceId)->value('id');
            }
        }

        if (!$sourceId || !KnowledgeSource::query()->whereKey($sourceId)->exists()) {
            return response()->json(['message' => 'Source de connaissance invalide.'], 422);
        }

        $document = KnowledgeDocument::create([
            'uuid'                => Str::uuid(),
            'knowledge_source_id' => $sourceId,
            'title'               => $data['title'] ?? null,
            'content_raw'         => $data['content_raw'],
            'language'            => $data['language'] ?? 'fr',
            'status'              => 'pending',
        ]);

        ReformulateDocumentJob::dispatch($document->id)->onQueue('reformulation');

        return response()->json(['data' => $document, 'message' => 'Document cree - reformulation et indexation en cours.'], 201);
    }

    public function showDocument(KnowledgeDocument $document): JsonResponse
    {
        return response()->json([
            'data' => $document->load(['chunks' => fn($q) => $q->select('id', 'knowledge_document_id', 'chunk_index', 'token_count', 'is_embedded')]),
        ]);
    }

    public function destroyDocument(KnowledgeDocument $document): JsonResponse
    {
        $document->delete();

        return response()->json(['message' => 'Document supprime.']);
    }

    public function triggerChunking(KnowledgeDocument $document): JsonResponse
    {
        $document->update(['status' => 'pending']);
        ChunkDocumentJob::dispatch($document->id)->onQueue('default');

        return response()->json(['message' => 'Chunking declenche.']);
    }

    public function triggerEmbedding(KnowledgeDocument $document): JsonResponse
    {
        foreach ($document->chunks()->where('is_embedded', false)->get() as $chunk) {
            GenerateEmbeddingJob::dispatch($chunk->id)->onQueue('embeddings');
        }

        return response()->json(['message' => 'Generation des embeddings declenchee.']);
    }
}
