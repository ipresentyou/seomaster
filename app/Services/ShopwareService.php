<?php

namespace App\Services;

use App\Models\ApiCredential;
use App\Models\SeoProject;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Response;

/**
 * ShopwareService
 *
 * Abstracts all Shopware 6 Admin API communication.
 * Tokens are cached per project to avoid redundant OAuth calls.
 */
class ShopwareService
{
    private string $apiUrl;
    private string $token;
    private SeoProject $project;

    // ── Boot ────────────────────────────────────────────────────────────────

    public function __construct(SeoProject $project, ApiCredential $credential)
    {
        $this->project = $project;

        $shopUrl          = rtrim($credential->getCredential('shop_url', ''), '/');
        $this->apiUrl     = $shopUrl . '/api';
        $this->token      = $this->resolveToken($shopUrl, $credential);
    }

    /**
     * Convenience factory: resolve credential for this project + user.
     */
    public static function forProject(SeoProject $project): self
    {
        if ($project->shopware_credential_id) {
            $credential = ApiCredential::where('id', $project->shopware_credential_id)
                                       ->where('is_active', true)
                                       ->first();
        } else {
            $credential = ApiCredential::shopwareFor($project->user_id);
        }

        if (! $credential) {
            throw new \RuntimeException('Keine Shopware-Credentials für dieses Projekt gefunden.');
        }

        return new self($project, $credential);
    }

    // ── Token ────────────────────────────────────────────────────────────────

    private function resolveToken(string $shopUrl, ApiCredential $credential): string
    {
        $cacheKey = 'sw_token_' . $this->project->id;

        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        $response = Http::asForm()->post($shopUrl . '/api/oauth/token', [
            'grant_type'    => 'client_credentials',
            'client_id'     => $credential->getCredential('client_id'),
            'client_secret' => $credential->getCredential('client_secret'),
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException(
                'Shopware OAuth-Fehler: HTTP ' . $response->status() . ' – ' . $response->body()
            );
        }

        $token = $response->json('access_token');

        // Shopware gibt die tatsächliche Gültigkeit vor (meist 600s) — 60s Sicherheitspuffer,
        // damit wir nie mit einem von Shopware bereits abgelaufenen Token arbeiten.
        $ttl = max(60, ((int) $response->json('expires_in', 600)) - 60);
        Cache::put($cacheKey, $token, $ttl);

        return $token;
    }

    // ── Language / SalesChannel ───────────────────────────────────────────────

    public function getLanguages(): array
    {
        $res = $this->post('/search/language', [
            'includes' => ['language' => ['id', 'name']],
        ]);

        $map = [];
        foreach ($res->json('data', []) as $l) {
            $map[$l['id']] = $l['name'] ?? '';
        }
        return $map;
    }

    public function getSalesChannels(): array
    {
        $res = $this->post('/search/sales-channel', [
            'filter'   => [['type' => 'equals', 'field' => 'typeId', 'value' => '8a243080f92e4c719546314b577cf82b']],
            'includes' => ['sales_channel' => ['id', 'name', 'navigationCategoryId']],
        ]);

        $channels = [];
        foreach ($res->json('data', []) as $sc) {

            if (empty($sc['id'])) continue; $id = $sc['id']; $channels[$id] = $sc;
        }
        return $channels;
    }

    public function getDomains(): array
    {
        $res = $this->post('/search/sales-channel-domain', [
            'limit' => 200,
        ]);

        $domains = [];
        foreach ($res->json('data', []) as $d) {
            $a = $d;
            $domains[$a['salesChannelId']][$a['languageId']] = [
                'url'      => rtrim($a['url'], '/'),
                'langId'   => $a['languageId'],
            ];
        }
        return $domains;
    }

    // ── Products ──────────────────────────────────────────────────────────────

    /**
     * Paginated product list. Search and sort run in Shopware; with
     * sw-inheritance variants are sorted/found by their inherited values.
     *
     * @return array{data: array, total: int}
     */
    public function getProducts(
        string $langId,
        int $limit = 50,
        string $search = '',
        int $page = 1,
        string $sort = 'name_asc',
        string $categoryId = '',
        array $productNumbers = [],
        string $seoFilter = '',
        string $seoTagName = ''
    ): array {
        $filters = [
            ['type' => 'equals', 'field' => 'active', 'value' => true],
        ];

        // categoriesRo enthält auch alle Elternkategorien → Unterkategorien sind eingeschlossen
        // (gleicher Filter wie im Shopware-Listing).
        if ($categoryId !== '') {
            $filters[] = ['type' => 'equals', 'field' => 'categoriesRo.id', 'value' => $categoryId];
        }

        if ($productNumbers) {
            $filters[] = ['type' => 'equalsAny', 'field' => 'productNumber', 'value' => array_values($productNumbers)];
        }

        $filters = array_merge($filters, $this->seoTagFilters($seoFilter, $seoTagName));

        if ($search) {
            $filters[] = ['type' => 'multi', 'operator' => 'or', 'queries' => [
                ['type' => 'contains', 'field' => 'name',          'value' => $search],
                ['type' => 'contains', 'field' => 'productNumber', 'value' => $search],
            ]];
        }

        // MySQL sorts NULL first on ASC → "missing first" works server-side.
        $sorting = match ($sort) {
            'name_desc'     => [['field' => 'name', 'order' => 'DESC']],
            'number_asc'    => [['field' => 'productNumber', 'order' => 'ASC']],
            'missing_title' => [['field' => 'metaTitle', 'order' => 'ASC'], ['field' => 'name', 'order' => 'ASC']],
            'missing_desc'  => [['field' => 'metaDescription', 'order' => 'ASC'], ['field' => 'name', 'order' => 'ASC']],
            default         => [['field' => 'name', 'order' => 'ASC']],
        };

        $res = $this->post('/search/product', [
            'page'             => max(1, $page),
            'limit'            => $limit,
            'total-count-mode' => 1,
            'filter'           => $filters,
            'includes'         => ['product' => self::PRODUCT_FIELDS],
            'sort'             => $sorting,
        ], $langId, ['sw-inheritance' => 'true']);

        return [
            'data'  => $this->resolveInheritedFields($res->json('data', []), $langId, self::PRODUCT_INHERITED),
            'total' => (int) $res->json('total', 0),
        ];
    }

    /** Fetch specific products (e.g. for status in other languages). */
    public function getProductsByIds(string $langId, array $ids): array
    {
        if (! $ids) return [];

        $res = $this->post('/search/product', [
            'limit'    => count($ids),
            'filter'   => [['type' => 'equalsAny', 'field' => 'id', 'value' => array_values($ids)]],
            'includes' => ['product' => self::PRODUCT_FIELDS],
        ], $langId, ['sw-inheritance' => 'true']);

        return $this->resolveInheritedFields($res->json('data', []), $langId, self::PRODUCT_INHERITED);
    }

    private const PRODUCT_FIELDS    = ['id', 'name', 'productNumber', 'translated', 'metaTitle', 'metaDescription', 'keywords', 'description', 'parentId'];
    private const PRODUCT_INHERITED = ['name', 'metaTitle', 'metaDescription', 'description', 'keywords'];

    /**
     * Product variants often leave name/meta fields empty and inherit them from
     * their parent product — the storefront resolves this automatically, but the
     * plain Admin API /search endpoint returns the raw (null) value. We fetch the
     * missing parents in one batched call and backfill the inherited values.
     */
    private function resolveInheritedFields(array $products, string $langId, array $fields): array
    {
        $parentIds = [];
        foreach ($products as $p) {
            if (empty($p['parentId'])) continue;
            foreach ($fields as $f) {
                if (($p['translated'][$f] ?? $p[$f] ?? '') === '') {
                    $parentIds[] = $p['parentId'];
                    break;
                }
            }
        }
        if (! $parentIds) return $products;

        $res = $this->post('/search/product', [
            'filter'   => [['type' => 'equalsAny', 'field' => 'id', 'value' => array_values(array_unique($parentIds))]],
            'includes' => ['product' => array_merge(['id'], $fields, ['translated'])],
        ], $langId);

        $parents = [];
        foreach ($res->json('data', []) as $parent) {
            $parents[$parent['id']] = $parent;
        }

        foreach ($products as &$p) {
            if (empty($p['parentId']) || ! isset($parents[$p['parentId']])) continue;
            $parent = $parents[$p['parentId']];

            foreach ($fields as $f) {
                if (($p['translated'][$f] ?? $p[$f] ?? '') !== '') continue;
                $value = $parent['translated'][$f] ?? $parent[$f] ?? '';
                if ($value === '') continue;
                $p[$f] = $value;
                $p['translated'][$f] = $value;
            }
        }

        return $products;
    }

    /**
     * Which of the given product numbers exist as active products.
     * Used to tell the user which numbers of a pasted list were not found.
     */
    public function findExistingProductNumbers(array $productNumbers): array
    {
        if (! $productNumbers) return [];

        $res = $this->post('/search/product', [
            'limit'    => count($productNumbers),
            'filter'   => [
                ['type' => 'equals',    'field' => 'active',        'value' => true],
                ['type' => 'equalsAny', 'field' => 'productNumber', 'value' => array_values($productNumbers)],
            ],
            'includes' => ['product' => ['id', 'productNumber']],
        ], '', ['sw-inheritance' => 'true']);

        return array_column($res->json('data', []), 'productNumber');
    }

    /**
     * $clearCache = false lets batch saves clear the shop's HTTP cache once
     * at the end instead of once per product.
     */
    public function saveProduct(string $productId, string $langId, array $payload, bool $clearCache = true): bool
    {
        $res = $this->patch('/product/' . $productId, $payload, $langId);
        $ok = in_array($res->status(), [200, 204]);
        if ($ok && $clearCache) $this->clearHttpCache();
        
        return $ok;
    }

    // ── SEOmaster-Tags ────────────────────────────────────────────────────────
    // Gespeicherte Produkte bekommen je Sprache einen Tag wie "SEOmaster DE", damit
    // man sie in Shopware wiederfindet und in SEOmaster nach optimiert/offen filtern kann.

    private array $tagNameCache = [];

    public function seoTagName(string $langId): string
    {
        if (! isset($this->tagNameCache[$langId])) {
            $code = '';
            try {
                $res = $this->post('/search/language', [
                    'ids'          => [$langId],
                    'associations' => ['locale' => new \stdClass],
                    'includes'     => ['language' => ['id', 'name', 'locale'], 'locale' => ['code']],
                ]);
                $code = (string) ($res->json('data.0.locale.code') ?? '');
                $name = (string) ($res->json('data.0.name') ?? '');
            } catch (\Throwable) {
                $name = '';
            }
            $suffix = $code !== '' ? strtoupper(strtok($code, '-_')) : ($name !== '' ? $name : substr($langId, 0, 6));
            $this->tagNameCache[$langId] = 'SEOmaster ' . $suffix;
        }
        return $this->tagNameCache[$langId];
    }

    /**
     * ID des Tags mit genau diesem Namen; null, wenn es ihn nicht gibt.
     * Wirft ShopwarePermissionException, wenn die Integration Tags nicht lesen darf.
     */
    public function findTagId(string $name): ?string
    {
        $res = $this->request(fn () => $this->postOnce('/search/tag', [
            'limit'    => 1,
            'filter'   => [['type' => 'equals', 'field' => 'name', 'value' => $name]],
            'includes' => ['tag' => ['id', 'name']],
        ]));
        return $res->json('data.0.id');
    }

    public function ensureTagId(string $name): string
    {
        if ($id = $this->findTagId($name)) return $id;

        $id = str_replace('-', '', (string) \Illuminate\Support\Str::uuid());
        $this->request(fn () => $this->postOnce('/tag', ['id' => $id, 'name' => $name]));
        return $id;
    }

    /**
     * Welche der IDs den Tag tragen. Bei Produkten zählt ein vom Hauptartikel geerbter Tag mit.
     * (tagIds ist in der Admin-API lesegeschützt, daher Filter auf tags.id.)
     *
     * @return string[]
     */
    public function taggedIds(string $entity, array $ids, string $tagId): array
    {
        $ids = array_values(array_unique($ids));
        if (! $ids) return [];

        $res = $this->request(fn () => $this->postOnce('/search/' . $entity, [
            'limit'    => count($ids),
            'filter'   => [
                ['type' => 'equalsAny', 'field' => 'id', 'value' => $ids],
                ['type' => 'equals', 'field' => 'tags.id', 'value' => $tagId],
            ],
            'includes' => [$entity => ['id']],
        ], $entity === 'product' ? ['sw-inheritance' => 'true'] : []));

        return array_column($res->json('data', []), 'id');
    }

    /**
     * Hängt den Tag an Produkte oder Kategorien an, ohne vorhandene Tags zu entfernen.
     * Varianten, die ihre Tags vom Hauptartikel erben, bekommen dessen Tags mit dazu –
     * sonst würden sie durch den eigenen Tag die geerbten verlieren.
     *
     * @return array<string,bool> id => erfolgreich
     */
    public function addTag(string $entity, array $ids, string $tagId): array
    {
        $ids = array_values(array_unique($ids));
        if (! $ids) return [];

        $isProduct = $entity === 'product';
        // Ohne sw-inheritance liefert die Verknüpfung nur die eigenen Tags.
        $own = $this->request(fn () => $this->postOnce('/search/' . $entity, [
            'ids'          => $ids,
            'limit'        => count($ids),
            'associations' => ['tags' => new \stdClass],
            'includes'     => [$entity => $isProduct ? ['id', 'parentId', 'tags'] : ['id', 'tags'], 'tag' => ['id']],
        ]))->json('data', []);

        $tagIdsOf = fn (array $e) => array_column($e['tags'] ?? [], 'id');

        $parentTags = [];
        $parentIds  = $isProduct
            ? array_values(array_unique(array_filter(array_map(
                fn ($p) => ! empty($p['parentId']) && ! $tagIdsOf($p) ? $p['parentId'] : null, $own
            ))))
            : [];
        if ($parentIds) {
            $parents = $this->request(fn () => $this->postOnce('/search/product', [
                'ids'          => $parentIds,
                'limit'        => count($parentIds),
                'associations' => ['tags' => new \stdClass],
                'includes'     => ['product' => ['id', 'tags'], 'tag' => ['id']],
            ]))->json('data', []);
            foreach ($parents as $p) $parentTags[$p['id']] = $tagIdsOf($p);
        }

        $result = array_fill_keys($ids, false);
        foreach ($own as $e) {
            $ownTags = $tagIdsOf($e);
            if (in_array($tagId, $ownTags, true)) { $result[$e['id']] = true; continue; }

            $tags = [$tagId];
            if ($isProduct && ! empty($e['parentId']) && ! $ownTags) {
                $tags = array_values(array_unique(array_merge($parentTags[$e['parentId']] ?? [], [$tagId])));
            }
            try {
                $res = $this->sendOnce('patch', '/' . $entity . '/' . $e['id'], ['tags' => array_map(fn ($id) => ['id' => $id], $tags)]);
                $result[$e['id']] = in_array($res->status(), [200, 204]);
            } catch (\Throwable) {
                $result[$e['id']] = false;
            }
        }
        return $result;
    }

    /** Filter "optimiert"/"offen" über den SEOmaster-Tag (braucht Leserecht auf "tag"). */
    private function seoTagFilters(string $seoFilter, string $seoTagName): array
    {
        if ($seoTagName === '') return [];
        $hasTag = ['type' => 'equals', 'field' => 'tags.name', 'value' => $seoTagName];
        return match ($seoFilter) {
            'done'  => [$hasTag],
            'open'  => [['type' => 'not', 'operator' => 'or', 'queries' => [$hasTag]]],
            default => [],
        };
    }

    /** Führt eine Anfrage aus und übersetzt fehlende Shopware-Rechte in eine eigene Exception. */
    private function request(callable $call): Response
    {
        try {
            $res = $call();
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $res = $e->response;
        }
        if ($res->status() === 403) {
            throw new ShopwarePermissionException($this->missingPrivileges($res));
        }
        if (! $res->successful()) {
            throw new \RuntimeException('Shopware HTTP ' . $res->status());
        }
        return $res;
    }

    private function missingPrivileges(Response $res): array
    {
        $detail = json_decode((string) $res->json('errors.0.detail', ''), true);
        return (array) ($detail['missingPrivileges'] ?? []);
    }

    // ── Categories ────────────────────────────────────────────────────────────

    /**
     * Paginated category list below the sales channel's navigation root.
     * Search and sort run in Shopware, so large category trees stay complete.
     *
     * @return array{data: array, total: int}
     */
    public function getCategories(
        string $langId,
        string $navRootId,
        int $limit = 50,
        int $page = 1,
        string $search = '',
        string $sort = 'name_asc',
        string $seoFilter = '',
        string $seoTagName = ''
    ): array {
        $filters = $this->categoryBaseFilters($navRootId);
        if ($search !== '') {
            $filters[] = ['type' => 'contains', 'field' => 'name', 'value' => $search];
        }
        $filters = array_merge($filters, $this->seoTagFilters($seoFilter, $seoTagName));

        // MySQL sorts NULL first on ASC → "missing first" works server-side.
        $sorting = match ($sort) {
            'name_desc'     => [['field' => 'name', 'order' => 'DESC']],
            'missing_title' => [['field' => 'metaTitle', 'order' => 'ASC'], ['field' => 'name', 'order' => 'ASC']],
            'missing_desc'  => [['field' => 'metaDescription', 'order' => 'ASC'], ['field' => 'name', 'order' => 'ASC']],
            default         => [['field' => 'name', 'order' => 'ASC']],
        };

        $res = $this->post('/search/category', [
            'page'              => max(1, $page),
            'limit'             => $limit,
            'total-count-mode'  => 1,
            'filter'            => $filters,
            'sort'              => $sorting,
            'includes'          => ['category' => self::CATEGORY_FIELDS],
        ], $langId);

        return [
            'data'  => $res->json('data', []),
            'total' => (int) $res->json('total', 0),
        ];
    }

    /**
     * All categories below the navigation root as id => "Parent › Child" label,
     * sorted by path — for the category filter on the product page.
     * Cached briefly because large trees need several API pages.
     */
    public function getCategoryOptions(string $langId, string $navRootId): array
    {
        if ($navRootId === '') return [];

        $cacheKey = 'sw_cat_options_' . $this->project->id . '_' . $navRootId . '_' . $langId;

        return Cache::remember($cacheKey, now()->addMinutes(15), function () use ($langId, $navRootId) {
            $options = [];
            for ($page = 1; $page <= 20; $page++) {
                $res = $this->post('/search/category', [
                    'page'     => $page,
                    'limit'    => 500,
                    'filter'   => $this->categoryBaseFilters($navRootId),
                    'includes' => ['category' => ['id', 'name', 'translated', 'breadcrumb']],
                ], $langId);

                $data = $res->json('data', []);
                foreach ($data as $cat) {
                    if ($cat['id'] === $navRootId) continue;
                    $crumbs = array_values($cat['translated']['breadcrumb'] ?? $cat['breadcrumb'] ?? []);
                    array_shift($crumbs); // Wurzelkategorie des Verkaufskanals weglassen
                    $label = $crumbs ? implode(' › ', $crumbs) : ($cat['translated']['name'] ?? $cat['name'] ?? $cat['id']);
                    $options[$cat['id']] = $label;
                }
                if (count($data) < 500) break;
            }

            natcasesort($options);
            return $options;
        });
    }

    /** Fetch specific categories (e.g. for status in other languages). */
    public function getCategoriesByIds(string $langId, array $ids): array
    {
        if (! $ids) return [];

        $res = $this->post('/search/category', [
            'limit'    => count($ids),
            'filter'   => [['type' => 'equalsAny', 'field' => 'id', 'value' => array_values($ids)]],
            'includes' => ['category' => self::CATEGORY_FIELDS],
        ], $langId);

        return $res->json('data', []);
    }

    private const CATEGORY_FIELDS = ['id', 'name', 'translated', 'metaTitle', 'metaDescription', 'keywords', 'description', 'type', 'cmsPageId'];

    private function categoryBaseFilters(string $navRootId): array
    {
        return [
            ['type' => 'equals', 'field' => 'active', 'value' => true],
            ['type' => 'multi', 'operator' => 'or', 'queries' => [
                ['type' => 'equals', 'field' => 'type', 'value' => 'page'],
                ['type' => 'equals', 'field' => 'type', 'value' => 'folder'],
                ['type' => 'equals', 'field' => 'type', 'value' => 'landingpage'],
            ]],
            ['type' => 'multi', 'operator' => 'or', 'queries' => [
                ['type' => 'contains', 'field' => 'path', 'value' => '|' . $navRootId . '|'],
                ['type' => 'equals',   'field' => 'id',   'value' => $navRootId],
            ]],
        ];
    }

    public function saveCategory(string $catId, string $langId, array $payload): bool
    {
        $res = $this->patch('/category/' . $catId, $payload, $langId);
        $ok = in_array($res->status(), [200, 204]);
        if ($ok) $this->clearHttpCache();
        return $ok;
    }

    // ── Media (Alt-Text) ──────────────────────────────────────────────────────

    public function getMedia(string $langId, int $limit = 50, bool $missingOnly = true): array
    {
        $payload = [
            'limit'    => $limit,
            'includes' => ['media' => ['id', 'fileName', 'url', 'alt', 'title', 'fileSize', 'mimeType']],
            'associations' => [
                'productMedia' => [
                    'limit'        => 10,
                    'associations' => [
                        'product' => ['includes' => ['product' => ['id', 'name', 'productNumber']]],
                    ],
                ],
            ],
        ];

        if ($missingOnly) {
            $payload['filter'] = [['type' => 'equals', 'field' => 'alt', 'value' => null]];
        }

        $res = $this->post('/search/media', $payload, $langId);
        return $res->json() ?? [];
    }

    public function saveMediaAlt(string $mediaId, string $langId, string $alt): bool
    {
        $res = $this->patch('/media/' . $mediaId, ['alt' => strip_tags($alt)], $langId);
        $ok = in_array($res->status(), [200, 204]);
        if ($ok) $this->clearHttpCache();
        
        return $ok;
    }

    // ── SEO URLs ──────────────────────────────────────────────────────────────

    public function getSeoUrls(array $foreignKeys, string $salesChannelId, string $langId): array
    {
        $res = $this->post('/search/seo-url', [
            'filter' => [
                ['type' => 'equals',    'field' => 'isCanonical',   'value' => true],
                ['type' => 'equalsAny', 'field' => 'foreignKey',    'value' => $foreignKeys],
                ['type' => 'equals',    'field' => 'salesChannelId','value' => $salesChannelId],
                ['type' => 'equals',    'field' => 'languageId',    'value' => $langId],
            ],
        ]);

        $urls = [];
        foreach ($res->json('data', []) as $s) {
            $urls[$s['foreignKey']] = $s['seoPathInfo'];
        }
        return $urls;
    }

    // ── HTTP Helpers ──────────────────────────────────────────────────────────

    private function headers(string $langId = ''): array
    {
        $h = [
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
        ];
        if ($langId) {
            $h['sw-language-id'] = $langId;
        }
        return $h;
    }

    private function post(string $path, array $body, string $langId = '', array $extraHeaders = []): Response
    {
        return Http::withHeaders(array_merge($this->headers($langId), $extraHeaders))
            ->timeout(60) // Increased from 20 to 60 seconds
            ->retry(2, 1000) // Retry 2 times with 1s delay
            ->post($this->apiUrl . $path, $body);
    }

    /** Ohne Wiederholungen – für Aufrufe, bei denen fehlende Rechte (403) zu erwarten sind. */
    private function postOnce(string $path, array $body, array $extraHeaders = []): Response
    {
        return $this->sendOnce('post', $path, $body, $extraHeaders);
    }

    private function sendOnce(string $method, string $path, array $body, array $extraHeaders = []): Response
    {
        return Http::withHeaders(array_merge($this->headers(), $extraHeaders))->timeout(30)->{$method}($this->apiUrl . $path, $body);
    }

    private function patch(string $path, array $body, string $langId = ''): Response
    {
        return Http::withHeaders($this->headers($langId))
            ->timeout(60) // Increased from 20 to 60 seconds
            ->retry(2, 1000) // Retry 2 times with 1s delay
            ->patch($this->apiUrl . $path, $body);
    }

    private function get(string $path, string $langId = ''): Response
    {
        return Http::withHeaders($this->headers($langId))
            ->timeout(60) // Increased from 20 to 60 seconds
            ->retry(2, 1000) // Retry 2 times with 1s delay
            ->get($this->apiUrl . $path);
    }


    public function clearHttpCache(): void
    {
        try {
            $this->post('/_action/cache', []);
        } catch (\Throwable) {}
    }
}
