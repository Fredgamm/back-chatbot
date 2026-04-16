<?php

namespace App\Core\Retrieval;

use App\Core\AI\AIClient;
use App\Domains\Knowledge\Models\KnowledgeChunk;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * KnowledgeRetriever — Moteur de recherche sémantique (RAG)
 *
 * Responsabilités :
 * - Générer l'embedding de la requête
 * - Chercher les chunks les plus proches via pgvector
 * - Filtrer par site, catégorie, langue
 * - Retourner les chunks ordonnés par pertinence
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
        ?int   $siteId = null,
        int    $topK = 5,
        float  $minScore = 0.70,
        ?string $language = null,
    ): array {
        // Pas de clé OpenAI → pas de recherche vectorielle
        if (!$this->aiClient->isConfigured()) {
            return [];
        }

        // 1. Générer l'embedding de la requête
        $queryEmbedding = $this->aiClient->embed($query);
        $vector = '[' . implode(',', $queryEmbedding) . ']';

        // 2. Recherche vectorielle via pgvector (cosine similarity)
        // Si pgvector n'est pas installé, on retourne une liste vide (pas de RAG)
        try {
            $results = DB::select("
                SELECT
                    kc.id,
                    kc.content_clean,
                    kc.metadata,
                    kc.knowledge_document_id,
                    1 - (ke.embedding <=> ?) AS score
                FROM knowledge_embeddings ke
                JOIN knowledge_chunks kc ON kc.id = ke.knowledge_chunk_id
                JOIN knowledge_documents kd ON kd.id = kc.knowledge_document_id
                JOIN knowledge_sources ks ON ks.id = kd.knowledge_source_id
                WHERE 1 = 1
                " . ($siteId ? "AND ks.site_id = {$siteId}" : '') . "
                " . ($language ? "AND kc.language = '{$language}'" : '') . "
                HAVING (1 - (ke.embedding <=> ?)) >= {$minScore}
                ORDER BY score DESC
                LIMIT {$topK}
            ", [$vector, $vector]);
        } catch (\Exception $e) {
            // pgvector non disponible — recherche sémantique désactivée
            return [];
        }

        return collect($results)->map(fn($row) => new RetrievedChunk(
            id:      $row->id,
            content: $row->content_clean,
            score:   round((float) $row->score, 4),
            meta:    json_decode($row->metadata ?? '{}', true),
        ))->all();
    }
}
