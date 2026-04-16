<?php

namespace App\Support\ContentCleaning;

/**
 * HtmlCleaner — Nettoyeur de contenu HTML WordPress
 *
 * Prépare le contenu brut WordPress pour l'indexation RAG :
 * - Supprime les balises HTML
 * - Supprime shortcodes WordPress
 * - Nettoie les espaces
 * - Normalise la ponctuation
 */
class HtmlCleaner
{
    public function clean(string $rawHtml): string
    {
        $text = $rawHtml;

        // Supprimer les shortcodes WordPress [shortcode]
        $text = preg_replace('/\[[^\]]+\]/', '', $text);

        // Supprimer les blocs script et style
        $text = preg_replace('/<(script|style)[^>]*>.*?<\/\1>/si', '', $text);

        // Convertir les balises de titre en texte avec saut de ligne
        $text = preg_replace('/<h[1-6][^>]*>(.*?)<\/h[1-6]>/i', "\n\n$1\n", $text);

        // Convertir <br> et <p> en sauts de ligne
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text);
        $text = preg_replace('/<\/p>/i', "\n\n", $text);
        $text = preg_replace('/<li[^>]*>/i', "\n- ", $text);

        // Supprimer toutes les balises restantes
        $text = strip_tags($text);

        // Décoder les entités HTML
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Normaliser les espaces multiples
        $text = preg_replace('/[ \t]+/', ' ', $text);

        // Normaliser les sauts de ligne multiples
        $text = preg_replace('/\n{3,}/', "\n\n", $text);

        return trim($text);
    }

    public function extractMeta(string $rawHtml): array
    {
        $meta = [];

        // Extraire le titre <title>
        if (preg_match('/<title[^>]*>(.*?)<\/title>/i', $rawHtml, $m)) {
            $meta['title'] = strip_tags($m[1]);
        }

        // Extraire la meta description
        if (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']+)/i', $rawHtml, $m)) {
            $meta['description'] = $m[1];
        }

        return $meta;
    }
}
