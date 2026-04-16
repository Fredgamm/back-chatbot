<?php

namespace App\Core\Retrieval;

/**
 * RetrievedChunk — Résultat d'une recherche sémantique
 */
readonly class RetrievedChunk
{
    public function __construct(
        public int    $id,
        public string $content,
        public float  $score,
        public array  $meta = [],
    ) {}
}
