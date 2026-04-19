<?php

namespace App\Domains\Site\Services;

use App\Domains\Knowledge\Models\KnowledgeDocument;
use App\Domains\Knowledge\Models\KnowledgeSource;
use App\Domains\Site\Models\Site;
use App\Domains\Site\Models\SitePage;
use App\Jobs\ReformulateDocumentJob;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SiteScanService
{
    private const SKIP_TYPES = [
        'nav_menu_item', 'wp_block', 'wp_navigation', 'attachment',
        'wp_template', 'wp_template_part', 'wp_global_styles',
        'wp_font_face', 'wp_font_family', 'wp_navigation_fallback',
        'revision', 'customize_changeset', 'oembed_cache', 'user_request',
    ];

    private const PER_PAGE = 10;

    private int $pagesScanned = 0;
    private int $pagesUpdated = 0;

    public function scan(Site $site): void
    {
        $baseUrl = rtrim($site->url, '/');
        $this->pagesScanned = 0;
        $this->pagesUpdated = 0;

        $postTypes = $this->discoverPostTypes($baseUrl, $site);

        foreach ($postTypes as $typeSlug => $restBase) {
            $source = $this->ensureSource($site, $baseUrl, $typeSlug);
            $this->scanType($site, $source, $baseUrl, $typeSlug, $restBase);
        }

        // WooCommerce products via dedicated endpoint
        if ($this->hasWooCommerce($baseUrl, $site)) {
            $source = $this->ensureSource($site, $baseUrl, 'wc_product');
            $this->scanWooCommerce($site, $source, $baseUrl);
        }

        Log::info('SiteScanService: scan complete', [
            'site_id'       => $site->id,
            'pages_scanned' => $this->pagesScanned,
            'pages_updated' => $this->pagesUpdated,
        ]);
    }

    private function discoverPostTypes(string $baseUrl, Site $site): array
    {
        // /types est un endpoint public — essayer sans auth d'abord pour éviter un 401
        $response = $this->wpGetPublic("{$baseUrl}/wp-json/wp/v2/types");
        if (!$response->successful()) {
            $response = $this->wpGet("{$baseUrl}/wp-json/wp/v2/types", [], $site);
        }

        if (!$response->successful()) {
            Log::warning('SiteScanService: cannot fetch /types, falling back to pages+posts', ['site' => $baseUrl]);
            return ['posts' => 'posts', 'pages' => 'pages'];
        }

        $types = $response->json();
        $result = [];

        foreach ($types as $slug => $typeData) {
            if (in_array($slug, self::SKIP_TYPES, true)) {
                continue;
            }

            // Only include types that are REST-accessible
            $restBase = $typeData['rest_base'] ?? $slug;
            if (empty($restBase)) {
                continue;
            }

            // Skip WooCommerce products here — handled via WC endpoint
            if ($slug === 'product') {
                continue;
            }

            $result[$slug] = $restBase;
        }

        Log::info('SiteScanService: discovered post types', [
            'types' => array_keys($result),
        ]);

        return $result ?: ['posts' => 'posts', 'pages' => 'pages'];
    }

    private function hasWooCommerce(string $baseUrl, Site $site): bool
    {
        $response = $this->wpGet("{$baseUrl}/wp-json/wc/v3/products", ['per_page' => 1], $site);
        return $response->successful();
    }

    private function scanType(Site $site, KnowledgeSource $source, string $baseUrl, string $typeSlug, string $restBase): void
    {
        $page = 1;
        do {
            $response = $this->wpGet("{$baseUrl}/wp-json/wp/v2/{$restBase}", [
                'per_page' => self::PER_PAGE,
                'page'     => $page,
                '_fields'  => 'id,title,content,excerpt,link,modified,status',
                'status'   => 'publish',
            ], $site);

            if (in_array($response->status(), [400, 404], true)) {
                break;
            }

            if (!$response->successful()) {
                Log::warning("SiteScanService: {$typeSlug} p{$page} failed", [
                    'site_id' => $site->id,
                    'status'  => $response->status(),
                ]);
                break;
            }

            $items = $response->json();
            if (empty($items)) {
                break;
            }

            foreach ($items as $item) {
                $updated = $this->upsertPage($site, $source, $typeSlug, $item);
                $this->pagesScanned++;
                if ($updated) {
                    $this->pagesUpdated++;
                }
            }

            $totalPages = (int) $response->header('X-WP-TotalPages', 1);
            $page++;
        } while ($page <= $totalPages);
    }

    private function scanWooCommerce(Site $site, KnowledgeSource $source, string $baseUrl): void
    {
        $page = 1;
        do {
            $response = $this->wpGet("{$baseUrl}/wp-json/wc/v3/products", [
                'per_page' => self::PER_PAGE,
                'page'     => $page,
                'status'   => 'publish',
            ], $site);

            if (!$response->successful()) {
                Log::warning('SiteScanService: WooCommerce products failed', [
                    'site_id' => $site->id,
                    'status'  => $response->status(),
                ]);
                break;
            }

            $items = $response->json();
            if (empty($items)) {
                break;
            }

            foreach ($items as $item) {
                $updated = $this->upsertWooProduct($site, $source, $item);
                $this->pagesScanned++;
                if ($updated) {
                    $this->pagesUpdated++;
                }
            }

            $totalPages = (int) $response->header('X-WP-TotalPages', 1);
            $page++;
        } while ($page <= $totalPages);
    }

    private function ensureSource(Site $site, string $baseUrl, string $typeSlug): KnowledgeSource
    {
        $labels = [
            'posts'      => 'Articles',
            'pages'      => 'Pages',
            'wc_product' => 'Produits WooCommerce',
            'courses'    => 'Formations (Tutor LMS)',
            'lessons'    => 'Leçons (Tutor LMS)',
            'quizzes'    => 'Quiz (Tutor LMS)',
            'product'    => 'Produits WooCommerce',
        ];

        $label = $labels[$typeSlug] ?? Str::title(str_replace(['_', '-'], ' ', $typeSlug));

        return KnowledgeSource::firstOrCreate(
            ['site_id' => $site->id, 'type' => 'wordpress_' . $typeSlug, 'bot_id' => $site->bot_id],
            [
                'name'      => $site->name . ' — ' . $label,
                'url'       => $baseUrl,
                'is_active' => true,
            ]
        );
    }

    private function upsertPage(Site $site, KnowledgeSource $source, string $typeSlug, array $item): bool
    {
        $wpPostId   = (string) $item['id'];
        $title      = $item['title']['rendered'] ?? '';
        $contentRaw = trim(strip_tags($item['content']['rendered'] ?? ''));
        $excerpt    = trim(strip_tags($item['excerpt']['rendered'] ?? ''));
        $url        = $item['link'] ?? '';
        $updatedAt  = isset($item['modified']) ? \Carbon\Carbon::parse($item['modified']) : now();

        // Build enriched raw content
        $parts = [];
        if ($title) $parts[] = "# {$title}";
        if ($excerpt && $excerpt !== $contentRaw) $parts[] = $excerpt;
        if ($contentRaw) $parts[] = $contentRaw;
        $contentForRag = implode("\n\n", array_filter($parts));

        $existing = SitePage::where('site_id', $site->id)
            ->where('wp_post_id', $wpPostId)
            ->first();

        if ($existing && $existing->wp_updated_at && $existing->wp_updated_at->gte($updatedAt)) {
            return false;
        }

        SitePage::updateOrCreate(
            ['site_id' => $site->id, 'wp_post_id' => $wpPostId],
            [
                'type'          => $typeSlug,
                'title'         => $title,
                'slug'          => Str::slug($title) ?: $typeSlug . '-' . $wpPostId,
                'url'           => $url,
                'content_raw'   => $contentRaw,
                'wp_updated_at' => $updatedAt,
            ]
        );

        $this->upsertDocument($source, $wpPostId, [
            'title'             => $title,
            'content_raw'       => $contentForRag,
            'language'          => 'fr',
            'status'            => 'pending',
            'source_updated_at' => $updatedAt,
            'meta'              => ['wp_post_id' => $wpPostId, 'url' => $url, 'type' => $typeSlug],
        ]);

        return true;
    }

    private function upsertWooProduct(Site $site, KnowledgeSource $source, array $item): bool
    {
        $wpPostId  = (string) $item['id'];
        $title     = $item['name'] ?? '';
        $url       = $item['permalink'] ?? '';
        $updatedAt = isset($item['date_modified']) ? \Carbon\Carbon::parse($item['date_modified']) : now();

        $existing = SitePage::where('site_id', $site->id)
            ->where('wp_post_id', 'wc_' . $wpPostId)
            ->first();

        if ($existing && $existing->wp_updated_at && $existing->wp_updated_at->gte($updatedAt)) {
            return false;
        }

        // Build rich product content
        $price        = $item['price'] ?? '';
        $regularPrice = $item['regular_price'] ?? '';
        $salePrice    = $item['sale_price'] ?? '';
        $stockStatus  = $item['stock_status'] ?? '';
        $stockQty     = $item['stock_quantity'] ?? null;
        $description  = trim(strip_tags($item['description'] ?? ''));
        $shortDesc    = trim(strip_tags($item['short_description'] ?? ''));
        $categories   = collect($item['categories'] ?? [])->pluck('name')->implode(', ');
        $tags         = collect($item['tags'] ?? [])->pluck('name')->implode(', ');
        $sku          = $item['sku'] ?? '';

        $parts = ["# {$title}"];
        if ($shortDesc) $parts[] = $shortDesc;

        $priceLine = '';
        if ($salePrice && $salePrice !== $regularPrice) {
            $priceLine = "**Prix :** ~~{$regularPrice} €~~ → **{$salePrice} €** (promotion)";
        } elseif ($price) {
            $priceLine = "**Prix :** {$price} €";
        }
        if ($priceLine) $parts[] = $priceLine;

        if ($stockStatus === 'instock') {
            $stockLine = '**Stock :** En stock';
            if ($stockQty !== null) $stockLine .= " ({$stockQty} unités)";
            $parts[] = $stockLine;
        } elseif ($stockStatus === 'outofstock') {
            $parts[] = '**Stock :** Rupture de stock';
        } elseif ($stockStatus === 'onbackorder') {
            $parts[] = '**Stock :** Sur commande';
        }

        if ($categories) $parts[] = "**Catégories :** {$categories}";
        if ($tags) $parts[] = "**Tags :** {$tags}";
        if ($sku) $parts[] = "**Référence (SKU) :** {$sku}";
        if ($description) $parts[] = $description;

        $contentForRag = implode("\n\n", array_filter($parts));

        SitePage::updateOrCreate(
            ['site_id' => $site->id, 'wp_post_id' => 'wc_' . $wpPostId],
            [
                'type'          => 'wc_product',
                'title'         => $title,
                'slug'          => Str::slug($title) ?: 'product-' . $wpPostId,
                'url'           => $url,
                'content_raw'   => $contentForRag,
                'wp_updated_at' => $updatedAt,
            ]
        );

        $this->upsertDocument($source, 'wc_' . $wpPostId, [
            'title'             => $title,
            'content_raw'       => $contentForRag,
            'language'          => 'fr',
            'status'            => 'pending',
            'source_updated_at' => $updatedAt,
            'meta'              => [
                'wp_post_id'   => $wpPostId,
                'url'          => $url,
                'type'         => 'wc_product',
                'price'        => $price,
                'stock_status' => $stockStatus,
                'categories'   => $categories,
                'sku'          => $sku,
            ],
        ]);

        return true;
    }

    private function upsertDocument(KnowledgeSource $source, string $wpPostId, array $docData): void
    {
        $document = KnowledgeDocument::where('knowledge_source_id', $source->id)
            ->whereRaw("meta->>'wp_post_id' = ?", [$wpPostId])
            ->first();

        if ($document) {
            $document->update($docData);
        } else {
            $document = KnowledgeDocument::create(array_merge(
                ['knowledge_source_id' => $source->id],
                $docData
            ));
        }

        ReformulateDocumentJob::dispatch($document->id)->onQueue('reformulation');
    }

    private function wpGet(string $url, array $params, Site $site): \Illuminate\Http\Client\Response
    {
        $firstResponse = Http::timeout(60)
            ->withoutVerifying()
            ->withOptions(['allow_redirects' => false])
            ->withHeaders($this->headers($site))
            ->get($url, $params);

        if (!in_array($firstResponse->status(), [301, 302, 307], true)) {
            return $firstResponse;
        }

        $location = $firstResponse->header('Location');

        if (str_starts_with($location, 'http')) {
            $cleanUrl = $location;
        } else {
            $parsed   = parse_url($url);
            $base     = $parsed['scheme'] . '://' . $parsed['host'];
            $cleanUrl = $base . '/' . ltrim($location, '/');
        }

        $cleanUrl = preg_replace('/([?&])doing_wp_cron=[^&]*(&?)/', '$1', $cleanUrl);
        $cleanUrl = rtrim($cleanUrl, '?&');

        return Http::timeout(60)
            ->withoutVerifying()
            ->withHeaders($this->headers($site))
            ->get($cleanUrl);
    }

    private function wpGetPublic(string $url, array $params = []): \Illuminate\Http\Client\Response
    {
        return Http::timeout(30)
            ->withoutVerifying()
            ->get($url, $params);
    }

    private function headers(Site $site): array
    {
        if ($site->api_key) {
            return ['Authorization' => 'Bearer ' . $site->api_key];
        }

        return [];
    }
}
