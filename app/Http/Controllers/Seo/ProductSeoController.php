<?php

namespace App\Http\Controllers\Seo;

use App\Models\SeoProject;
use App\Services\ShopwarePermissionException;
use App\Services\StorefrontScraper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductSeoController extends BaseSeoController
{
    private const PAGE_SIZES = [25, 50, 100, 250, 500];

    /** Max. Artikelnummern pro eingefügter Liste (= größte Seitengröße, also eine Seite). */
    private const MAX_NUMBERS = 500;

    /** Max. Produkte pro Sammel-Speicheranfrage; das Frontend teilt größere Mengen auf. */
    private const SAVE_BATCH_SIZE = 25;

    public function __construct(private StorefrontScraper $scraper) {}

    // ── Index ─────────────────────────────────────────────────────────────────

    public function index(Request $request, SeoProject $project)
    {
        try {
            $this->bootProject($project);

            $selectedSc   = (string) $request->input('sc', '');
            $selectedLang = (string) $request->input('lang', '');
            $categoryId   = (string) $request->input('cat', '');
            $numbersMode  = $request->boolean('numbers');
            $numbers      = $numbersMode
                ? (array) $request->session()->get($this->numbersSessionKey($project), [])
                : [];
            // Eine eingefügte Liste soll komplett auf eine Seite passen.
            $limit        = (int) $request->input('max', $numbersMode ? self::MAX_NUMBERS : 50);
            $limit        = in_array($limit, self::PAGE_SIZES, true) ? $limit : 50;
            $page         = max(1, (int) $request->input('page', 1));
            $total        = 0;
            $search       = (string) $request->input('search', '');
            $sort         = (string) $request->input('sort', 'name_asc');
            $seoFilter    = in_array($request->input('seo'), ['done', 'open'], true) ? $request->input('seo') : '';
            $seoTag       = ['name' => '', 'id' => null, 'available' => false, 'missing' => []];

            $meta = $this->buildPageMeta($selectedSc, $selectedLang);
            if (! $selectedSc)   $selectedSc   = array_key_first($meta['salesChannels']) ?? '';
            if (! $selectedLang) $selectedLang = array_key_first($meta['domains'][$selectedSc] ?? []) ?? '';

            $navRootId       = $meta['salesChannels'][$selectedSc]['navigationCategoryId'] ?? '';
            $categoryOptions = $selectedSc && $selectedLang
                ? $this->shopware->getCategoryOptions($selectedLang, $navRootId)
                : [];
            if (! isset($categoryOptions[$categoryId])) $categoryId = '';

            $missingNumbers = $numbers
                ? array_values(array_diff($numbers, $this->shopware->findExistingProductNumbers($numbers)))
                : [];

            if ($selectedLang) $seoTag = $this->seoTagInfo($selectedLang);
            if (! $seoTag['available']) $seoFilter = '';

            $rows = [];
            if ($selectedSc && $selectedLang && ! ($numbersMode && ! $numbers)) {
                $result      = $this->shopware->getProducts(
                    $selectedLang, $limit, $search, $page, $sort, $categoryId, $numbers,
                    $seoFilter, $seoTag['available'] ? $seoTag['name'] : ''
                );
                $rawProducts = $result['data'];
                $total       = $result['total'];
                $productIds  = array_column($rawProducts, 'id');
                $seoUrls     = $productIds ? $this->shopware->getSeoUrls($productIds, $selectedSc, $selectedLang) : [];
                $base        = $meta['domains'][$selectedSc][$selectedLang]['url'] ?? '';

                // Für alle anderen Sprachen dieses Sales Channels den Optimierungsstatus
                // nachladen, damit die Liste "✅ DE optimiert / ⚠️ EN fehlt" anzeigen kann.
                $domainLangIds = array_keys($meta['domains'][$selectedSc] ?? []);
                $otherLangStatuses = [];
                foreach ($domainLangIds as $otherLangId) {
                    if ($otherLangId === $selectedLang) continue;
                    $otherRaw = $this->shopware->getProductsByIds($otherLangId, $productIds);
                    foreach ($otherRaw as $p) {
                        $b = $p;
                        $otherLangStatuses[$p['id']][$otherLangId] = [
                            'hasTitle' => ! empty($b['translated']['metaTitle']       ?? $b['metaTitle']       ?? ''),
                            'hasDesc'  => ! empty($b['translated']['metaDescription'] ?? $b['metaDescription'] ?? ''),
                        ];
                    }
                }

                foreach ($rawProducts as $prod) {
                    $a = $prod;
                    $productNumber = $a['productNumber'] ?? '';
                    // Manche Produkte haben keinen übersetzten Namen — Produktnummer als Fallback,
                    // damit weder die Liste noch die KI-Generierung mit einem leeren Titel dastehen.
                    $name  = ($a['translated']['name'] ?? $a['name'] ?? '') ?: $productNumber;
                    $title = $a['translated']['metaTitle']       ?? $a['metaTitle']       ?? '';
                    $desc  = $a['translated']['metaDescription'] ?? $a['metaDescription'] ?? '';
                    $rows[] = [
                        'id'            => $prod['id'],
                        'name'          => $name,
                        'productNumber' => $productNumber,
                        'title'         => $title,
                        'metaDesc'      => $desc,
                        'description'   => $a['translated']['description']     ?? $a['description']     ?? '',
                    'keywords'      => $a['translated']['keywords']          ?? $a['keywords']          ?? '',
                    'seoTagged'     => $seoTag['id'] !== null && in_array($seoTag['id'], $prod['tagIds'] ?? [], true),
                    'url'           => isset($seoUrls[$prod['id']]) ? $base . '/' . ltrim($seoUrls[$prod['id']], '/') : '',
                    'langStatus'    => $this->buildLangStatus(
                        $selectedLang, ! empty($title), ! empty($desc),
                        $otherLangStatuses[$prod['id']] ?? [], $meta['languages'], $domainLangIds
                    ),
                ];
            }
        }

        $isGerman     = $this->isGermanLanguage($meta['languages'][$selectedLang] ?? '');
        $customPrompt = $this->customPromptFor($project, $selectedLang, $isGerman);

        return view('seo.products.index', array_merge($meta, compact(
            'project', 'rows', 'selectedSc', 'selectedLang', 'limit', 'search', 'sort', 'isGerman', 'customPrompt', 'page', 'total',
            'categoryId', 'categoryOptions', 'numbersMode', 'numbers', 'missingNumbers', 'seoFilter', 'seoTag'
        )));
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            // Connection timeout or network error
            return view('seo.products.index', [
                'project' => $project,
                'rows' => [],
                'selectedSc' => $selectedSc ?? '',
                'selectedLang' => $selectedLang ?? '',
                'limit' => $limit ?? 50,
                'page' => $page ?? 1,
                'total' => 0,
                'search' => $search ?? '',
                'sort' => $sort ?? 'name_asc',
                'isGerman' => true,
                'customPrompt' => $this->customPromptFor($project, $selectedLang ?? '', true),
                'connectionError' => 'Verbindung zum Shopware-Shop fehlgeschlagen. Bitte überprüfen Sie, ob der Shop erreichbar ist und die API-Zugangsdaten korrekt sind.',
                'languages' => [],
                'domainName' => $project->name ?? '',
                'salesChannels' => [],
                'domains' => [],
                'storefrontUrl' => '',
                'categoryId' => '',
                'categoryOptions' => [],
                'numbersMode' => false,
                'numbers' => [],
                'missingNumbers' => [],
            ]);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            // HTTP errors (401, 403, 500, etc.)
            $errorMessage = 'API-Anfrage fehlgeschlagen';
            if ($e->response->status() === 401) {
                $errorMessage = 'API-Anmeldung fehlgeschlagen. Bitte überprüfen Sie die Shopware API-Zugangsdaten.';
            } elseif ($e->response->status() === 403) {
                $errorMessage = 'Keine Berechtigung für diese Shopware-API-Ressource.';
            } elseif ($e->response->status() >= 500) {
                $errorMessage = 'Shopware-Serverfehler. Bitte versuchen Sie es später erneut.';
            }
            
            return view('seo.products.index', [
                'project' => $project,
                'rows' => [],
                'selectedSc' => $selectedSc ?? '',
                'selectedLang' => $selectedLang ?? '',
                'limit' => $limit ?? 50,
                'page' => $page ?? 1,
                'total' => 0,
                'search' => $search ?? '',
                'sort' => $sort ?? 'name_asc',
                'isGerman' => true,
                'customPrompt' => $this->customPromptFor($project, $selectedLang ?? '', true),
                'connectionError' => $errorMessage,
                'languages' => [],
                'domainName' => $project->name ?? '',
                'salesChannels' => [],
                'domains' => [],
                'storefrontUrl' => '',
                'categoryId' => '',
                'categoryOptions' => [],
                'numbersMode' => false,
                'numbers' => [],
                'missingNumbers' => [],
            ]);
        } catch (\Exception $e) {
            // Other errors
            return view('seo.products.index', [
                'project' => $project,
                'rows' => [],
                'selectedSc' => $selectedSc ?? '',
                'selectedLang' => $selectedLang ?? '',
                'limit' => $limit ?? 50,
                'page' => $page ?? 1,
                'total' => 0,
                'search' => $search ?? '',
                'sort' => $sort ?? 'name_asc',
                'isGerman' => true,
                'customPrompt' => $this->customPromptFor($project, $selectedLang ?? '', true),
                'connectionError' => 'Fehler beim Laden der Produkte: ' . $e->getMessage(),
                'languages' => [],
                'domainName' => $project->name ?? '',
                'salesChannels' => [],
                'domains' => [],
                'storefrontUrl' => '',
                'categoryId' => '',
                'categoryOptions' => [],
                'numbersMode' => false,
                'numbers' => [],
                'missingNumbers' => [],
            ]);
        }
    }

    // ── Artikelnummern-Liste ─────────────────────────────────────────────────

    /**
     * Speichert eine eingefügte Artikelnummern-Liste in der Session und leitet auf die
     * Liste um. Über die Session statt per URL, weil 500 Nummern die maximale
     * URL-Länge des Webservers überschreiten können.
     */
    public function loadNumbers(Request $request, SeoProject $project)
    {
        abort_unless($project->user_id === auth()->id(), 403);

        $v = $request->validate([
            'numbers_text' => 'required|string|max:50000',
            'sc'           => 'nullable|string',
            'lang'         => 'nullable|string',
        ]);

        $numbers = array_values(array_unique(array_filter(
            array_map('trim', preg_split('/[\r\n,;\t]+/', $v['numbers_text'])),
            fn ($n) => $n !== ''
        )));

        if (count($numbers) > self::MAX_NUMBERS) {
            return back()->withInput()->withErrors([
                'numbers_text' => 'Bitte höchstens ' . self::MAX_NUMBERS . ' Artikelnummern auf einmal einfügen (aktuell ' . count($numbers) . ').',
            ]);
        }

        $request->session()->put($this->numbersSessionKey($project), $numbers);

        return redirect()->route('seo.products', array_filter([
            'project' => $project,
            'sc'      => $v['sc'] ?? '',
            'lang'    => $v['lang'] ?? '',
            'numbers' => 1,
        ]));
    }

    private function numbersSessionKey(SeoProject $project): string
    {
        return 'seo.product_numbers.' . $project->id;
    }

    // ── Analyze storefront page ───────────────────────────────────────────────

    public function analyze(Request $request, SeoProject $project): JsonResponse
    {
        return $this->guardJson(function () use ($request, $project) {
            $this->bootProject($project);
            $url = $request->input('url', '');

            if (! filter_var($url, FILTER_VALIDATE_URL)) {
                return $this->err('Ungültige URL');
            }

            return $this->ok($this->scraper->scrapeProduct($url));
        });
    }

    // ── AI Generate ───────────────────────────────────────────────────────────

    public function generate(Request $request, SeoProject $project): JsonResponse
    {
        return $this->guardJson(function () use ($request, $project) {
            $this->bootProject($project);

            $v = $request->validate([
                'name'               => 'nullable|string|max:255',
                'productNumber'      => 'nullable|string',
                'content'            => 'nullable|string',
                'h1'                 => 'nullable|string',
                'price'              => 'nullable|string',
                'features'           => 'nullable|string',
                'customInstructions' => 'nullable|string|max:3000',
                'targetLang'         => 'nullable|string',
                'domain'             => 'nullable|string',
                'generate'           => 'required|array',
                'generate.*'         => 'in:title,desc,text',
            ]);

            // Shopware-Name kann für nicht übersetzte Produkte leer sein —
            // Produktnummer/H1 dienen dann als Ersatz-Bezeichner für die KI.
            $entityName = $v['name'] ?: ($v['h1'] ?: ($v['productNumber'] ?: 'Produkt'));

            $result = [];
            $tokens = 0;

            if (in_array('title', $v['generate']) || in_array('desc', $v['generate'])) {
                $meta = $this->getAi()->generateMeta(
                    entityName:         $entityName,
                    entityType:         'product',
                    pageContent:        $v['content']  ?? '',
                    h1:                 $v['h1']        ?? '',
                    targetLanguage:     $v['targetLang'] ?? '',
                    storefrontDomain:   $v['domain']   ?? '',
                    customInstructions: $v['customInstructions'] ?? '',
                    extra: array_filter([
                        'productNumber' => $v['productNumber'] ?? '',
                        'price'         => $v['price']         ?? '',
                        'features'      => $v['features']      ?? '',
                    ]),
                );
                if (isset($meta['error'])) return $this->err($meta['error']);
                if (! in_array('title', $v['generate'])) unset($meta['title']);
                if (! in_array('desc',  $v['generate'])) unset($meta['metaDesc']);
                $result = array_merge($result, $meta);
                $tokens += 400;
            }

            if (in_array('text', $v['generate'])) {
                $seo = $this->getAi()->generateSeoText(
                    entityName:         $entityName,
                    entityType:         'product',
                    pageContent:        $v['content']  ?? '',
                    h1:                 $v['h1']        ?? '',
                    targetLanguage:     $v['targetLang'] ?? '',
                    customInstructions: $v['customInstructions'] ?? '',
                    extra: array_filter([
                        'productNumber' => $v['productNumber'] ?? '',
                        'price'         => $v['price']         ?? '',
                        'features'      => $v['features']      ?? '',
                    ]),
                );
                if (isset($seo['error'])) return $this->err($seo['error']);
                $result = array_merge($result, $seo);
                $tokens += 1000;
            }

            $this->log('meta.generated', 'product', '', [], $tokens);

            return $this->ok($result);
        });
    }

    // ── Save to Shopware ──────────────────────────────────────────────────────

    public function save(Request $request, SeoProject $project): JsonResponse
    {
        return $this->guardJson(function () use ($request, $project) {
            $this->bootProject($project);

            $v = $request->validate([
                'productId' => 'required|string',
                'langId'    => 'required|string',
                'title'     => 'nullable|string|max:255',
                'metaDesc'  => 'nullable|string|max:500',
                'seoText'   => 'nullable|string',
                'tag'       => 'sometimes|boolean',
            ]);

            $payload = $this->productPayload($v);

            $ok = $this->shopware->saveProduct($v['productId'], $v['langId'], $payload);
            if (! $ok) return $this->err('Shopware PATCH fehlgeschlagen', 500);

            $this->log('meta.saved', 'product', $v['productId'], $payload);

            $tagged = false; $tagError = null;
            if ($payload !== [] && ($v['tag'] ?? false)) {
                [$res, $tagError] = $this->tagSaved([$v['productId']], $v['langId']);
                $tagged = $res[$v['productId']] ?? false;
            }

            return $this->ok(['tagged' => $tagged, 'tagError' => $tagError]);
        });
    }

    /**
     * Speichert mehrere Produkte auf einmal ("Alle speichern"). Ein Fehler bei einem
     * Produkt bricht die anderen nicht ab; der Shopware-Cache wird nur einmal am Ende
     * geleert statt pro Produkt.
     */
    public function saveBatch(Request $request, SeoProject $project): JsonResponse
    {
        return $this->guardJson(function () use ($request, $project) {
            $this->bootProject($project);
            if ($denied = $this->denyWithoutBatch()) return $denied;

            $v = $request->validate([
                'langId'             => 'required|string',
                'items'              => 'required|array|min:1|max:' . self::SAVE_BATCH_SIZE,
                'items.*.productId'  => 'required|string',
                'items.*.title'      => 'nullable|string|max:255',
                'items.*.metaDesc'   => 'nullable|string|max:500',
                'items.*.seoText'    => 'nullable|string',
                'tag'                => 'sometimes|boolean',
            ]);

            $results = [];
            $anySaved = false;
            foreach ($v['items'] as $item) {
                $payload = $this->productPayload($item);
                try {
                    $ok = $payload === [] || $this->shopware->saveProduct($item['productId'], $v['langId'], $payload, false);
                } catch (\Throwable $e) {
                    $ok = false;
                }
                if ($ok && $payload !== []) {
                    $anySaved = true;
                    $this->log('meta.saved', 'product', $item['productId'], $payload);
                }
                $results[] = ['productId' => $item['productId'], 'success' => $ok];
            }

            // Erfolgreich gespeicherte (geänderte) Produkte in einem Rutsch taggen.
            $tagError = null;
            if ($v['tag'] ?? false) {
                $toTag = [];
                foreach ($v['items'] as $k => $item) {
                    if ($results[$k]['success'] && $this->productPayload($item) !== []) $toTag[] = $item['productId'];
                }
                if ($toTag) {
                    [$tagRes, $tagError] = $this->tagSaved($toTag, $v['langId']);
                    foreach ($results as &$r) $r['tagged'] = $tagRes[$r['productId']] ?? false;
                    unset($r);
                }
            }

            if ($anySaved) $this->shopware->clearHttpCache();

            return $this->ok(['results' => $results, 'tagError' => $tagError]);
        });
    }

    /** Name, ID und Verfügbarkeit des SEOmaster-Tags für diese Sprache. */
    private function seoTagInfo(string $langId): array
    {
        $name = $this->shopware->seoTagName($langId);
        try {
            return ['name' => $name, 'id' => $this->shopware->findTagId($name), 'available' => true, 'missing' => []];
        } catch (ShopwarePermissionException $e) {
            return ['name' => $name, 'id' => null, 'available' => false, 'missing' => $e->missingPrivileges];
        } catch (\Throwable) {
            return ['name' => $name, 'id' => null, 'available' => false, 'missing' => []];
        }
    }

    /**
     * Setzt den SEOmaster-Tag der Sprache an die Produkte. Ein Fehler hier macht das
     * Speichern nicht rückgängig, sondern wird nur gemeldet.
     *
     * @return array{0: array<string,bool>, 1: ?string}
     */
    private function tagSaved(array $productIds, string $langId): array
    {
        try {
            $tagId = $this->shopware->ensureTagId($this->shopware->seoTagName($langId));
            $res   = $this->shopware->addTagToProducts($productIds, $tagId);
            $error = in_array(false, $res, true) ? 'Tag konnte nicht bei allen Produkten gesetzt werden.' : null;
            return [$res, $error];
        } catch (ShopwarePermissionException $e) {
            $missing = implode(', ', $e->missingPrivileges) ?: 'Tags lesen/anlegen';
            return [array_fill_keys($productIds, false), "Gespeichert, aber Tag nicht gesetzt: Der Shopware-Integration fehlen Rechte ({$missing})."];
        } catch (\Throwable $e) {
            \Log::warning('SEOmaster-Tag fehlgeschlagen', ['error' => $e->getMessage()]);
            return [array_fill_keys($productIds, false), 'Gespeichert, aber Tag konnte nicht gesetzt werden.'];
        }
    }

    private function productPayload(array $v): array
    {
        return array_filter([
            'metaTitle'       => strip_tags($v['title']    ?? ''),
            'metaDescription' => strip_tags($v['metaDesc'] ?? ''),
            'description'     => \App\Services\AiService::cleanSeoHtml($v['seoText'] ?? ''),
        ], fn($val) => $val !== '');
    }
}
