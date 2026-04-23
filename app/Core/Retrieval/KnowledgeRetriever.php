<?php

namespace App\Core\Retrieval;

use App\Core\AI\AIClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * KnowledgeRetriever - Moteur de recherche semantique (RAG)
 *
 * Responsabilites :
 * - Generer l'embedding de la requete
 * - Chercher les chunks les plus proches via pgvector
 * - Fallback lexical quand le vectoriel est indisponible/vide
 * - Filtrer par site et langue
 */
class KnowledgeRetriever
{
    public function __construct(
        protected AIClient $aiClient,
    ) {}

    /**
     * @return array<RetrievedChunk>
     */
    public function retrieve(
        string $query,
        ?int $siteId = null,
        int $topK = 5,
        float $minScore = 0.55,
        ?string $language = null,
    ): array {
        $results = [];

        if ($this->aiClient->isConfigured() && Schema::hasColumn('knowledge_embeddings', 'embedding')) {
            $results = $this->vectorSearch($query, $siteId, $topK, $minScore, $language);
        }

        if (empty($results)) {
            $results = $this->lexicalSearch($query, $siteId, $topK, $language);
        }

        return $this->mapResults($results);
    }

    /**
     * @return array<int, object>
     */
    protected function vectorSearch(
        string $query,
        ?int $siteId,
        int $topK,
        float $minScore,
        ?string $language,
    ): array {
        try {
            $queryEmbedding = $this->aiClient->embed($query);
            $vector = '[' . implode(',', $queryEmbedding) . ']';

            $rows = DB::table('knowledge_embeddings as ke')
                ->join('knowledge_chunks as kc', 'kc.id', '=', 'ke.knowledge_chunk_id')
                ->join('knowledge_documents as kd', 'kd.id', '=', 'kc.knowledge_document_id')
                ->join('knowledge_sources as ks', 'ks.id', '=', 'kd.knowledge_source_id')
                ->whereNull('kd.deleted_at')
                ->whereNull('ks.deleted_at')
                ->when($siteId, fn($q) => $q->where('ks.site_id', $siteId))
                ->when($language, fn($q) => $q->where('kc.language', $language))
                ->selectRaw(
                    "kc.id, kc.content_clean, kc.metadata, kd.title as document_title, kd.meta as document_meta, (1 - (ke.embedding <=> ?::vector)) as score",
                    [$vector]
                )
                ->whereRaw('(1 - (ke.embedding <=> ?::vector)) >= ?', [$vector, $minScore])
                ->orderByDesc('score')
                ->limit($topK)
                ->get();

            return $rows->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * @return array<int, object>
     */
    protected function lexicalSearch(
        string $query,
        ?int $siteId,
        int $topK,
        ?string $language,
    ): array {
        $terms = collect(preg_split('/[\s,;:.!?()\[\]{}"\']+/', mb_strtolower($query)))
            ->filter(fn($term) => mb_strlen($term) >= 3)
            ->unique()
            ->take(8)
            ->values()
            ->all();

        if (empty($terms)) {
            return [];
        }

        $scoreParts = [];
        $scoreBindings = [];
        foreach ($terms as $term) {
            $like = '%' . $term . '%';
            $scoreParts[] = '(CASE WHEN kd.title ILIKE ? THEN 2 ELSE 0 END + CASE WHEN kc.content_clean ILIKE ? THEN 1 ELSE 0 END)';
            $scoreBindings[] = $like;
            $scoreBindings[] = $like;
        }
        $scoreExpr = implode(' + ', $scoreParts);

        $rows = DB::table('knowledge_chunks as kc')
            ->join('knowledge_documents as kd', 'kd.id', '=', 'kc.knowledge_document_id')
            ->join('knowledge_sources as ks', 'ks.id', '=', 'kd.knowledge_source_id')
            ->whereNull('kd.deleted_at')
            ->whereNull('ks.deleted_at')
            ->when($siteId, fn($q) => $q->where('ks.site_id', $siteId))
            ->when($language, fn($q) => $q->where('kc.language', $language))
            ->where(function ($q) use ($terms) {
                foreach ($terms as $term) {
                    $like = '%' . $term . '%';
                    $q->orWhere('kc.content_clean', 'ILIKE', $like)
                        ->orWhere('kd.title', 'ILIKE', $like);
                }
            })
            ->selectRaw(
                "kc.id, kc.content_clean, kc.metadata, kd.title as document_title, kd.meta as document_meta, ({$scoreExpr} + 0.5) as score",
                $scoreBindings
            )
            ->orderByDesc('score')
            ->orderBy('kc.id')
            ->limit($topK)
            ->get();

        return $rows->all();
    }

    /**
     * @param array<int, object> $rows
     * @return array<RetrievedChunk>
     */
    protected function mapResults(array $rows): array
    {
        return Collection::make($rows)->map(function ($row) {
            $chunkMeta = is_string($row->metadata ?? null)
                ? json_decode($row->metadata, true)
                : ($row->metadata ?? []);
            $documentMeta = is_string($row->document_meta ?? null)
                ? json_decode($row->document_meta, true)
                : ($row->document_meta ?? []);

            return new RetrievedChunk(
                id: (int) $row->id,
                content: (string) $row->content_clean,
                score: round((float) ($row->score ?? 0), 4),
                meta: array_merge(
                    is_array($chunkMeta) ? $chunkMeta : [],
                    is_array($documentMeta) ? $documentMeta : [],
                    ['document_title' => $row->document_title ?? null],
                ),
            );
        })->all();
    }
}
