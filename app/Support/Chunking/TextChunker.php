<?php

namespace App\Support\Chunking;

/**
 * TextChunker — Découpe un texte long en blocs pour le RAG
 *
 * Stratégie : découpe par paragraphes avec overlap
 * pour préserver le contexte entre les chunks.
 */
class TextChunker
{
    public function __construct(
        protected int $maxTokens   = 400,
        protected int $overlapSize = 50,
    ) {}

    /** @return string[] */
    public function chunk(string $text): array
    {
        $paragraphs = $this->splitIntoParagraphs($text);
        $chunks     = [];
        $current    = '';

        foreach ($paragraphs as $paragraph) {
            $combined = trim($current . "\n\n" . $paragraph);

            if ($this->estimateTokens($combined) > $this->maxTokens && $current !== '') {
                $chunks[] = trim($current);
                // Overlap : on garde la dernière phrase du chunk précédent
                $current = $this->extractOverlap($current) . "\n\n" . $paragraph;
            } else {
                $current = $combined;
            }
        }

        if (trim($current) !== '') {
            $chunks[] = trim($current);
        }

        return $chunks;
    }

    public function estimateTokens(string $text): int
    {
        // Approximation : 1 token ≈ 4 caractères en français/anglais
        return (int) ceil(mb_strlen($text) / 4);
    }

    protected function splitIntoParagraphs(string $text): array
    {
        return array_filter(
            preg_split('/\n{2,}/', $text),
            fn($p) => trim($p) !== ''
        );
    }

    protected function extractOverlap(string $chunk): string
    {
        $sentences = preg_split('/(?<=[.!?])\s+/', $chunk);
        $overlap   = array_slice($sentences, -2);
        return implode(' ', $overlap);
    }
}
