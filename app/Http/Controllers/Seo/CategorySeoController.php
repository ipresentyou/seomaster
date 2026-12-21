<?php

namespace App\Http\Controllers\Seo;

use App\Models\SeoProject;
use App\Services\StorefrontScraper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategorySeoController extends BaseSeoController
{
    private const PAGE_SIZES = [25, 50, 100, 250];

    public function __construct(private StorefrontScraper $scraper) {}

    // ── Index ─────────────────────────────────────────────────────────────────

    public function index(Request $request, SeoProject $project)
    {
        try {
            $this->bootProject($project);

            $selectedSc   = (string) $request->input('sc', '');
            $selectedLang = (string) $request->input('lang', '');
            $limit        = (int) $request->input('max', 50);
            $limit        = in_array($limit, self::PAGE_SIZES, true) ? $limit : 50;
            $page         = max(1, (int) $request->input('page', 1));
            $total        = 0;
            $search       = trim((string) $request->input('search', ''));
            $sort         = (string) $request->input('sort', 'name_asc');
            $seoFilter    = in_array($request->input('seo'), ['done', 'open'], true) ? $request->input('seo') : '';
            $seoTag       = ['name' => '', 'id' => null, 'available' => false, 'missing' => []];

            $meta = $this->buildPageMeta($selectedSc, $selectedLang);
            $salesChannels = $meta['salesChannels'];

            if (! $selectedSc) $selectedSc   = array_key_first($salesChannels) ?? '';
            if (! $selectedLang) $selectedLang = array_key_first($meta['domains'][$selectedSc] ?? []) ?? '';

            if ($selectedLang) $seoTag = $this->seoTagInfo($selectedLang);
            if (! $seoTag['available']) $seoFilter = '';

            $rows = [];
            $storefrontDomain = $meta['domains'][$selectedSc][$selectedLang]['url'] ?? '';
            if ($selectedSc && $selectedLang && isset($salesChannels[$selectedSc])) {
                $navRootId   = $salesChannels[$selectedSc]['navigationCategoryId'] ?? '';
                $result        = $navRootId
                    ? $this->shopware->getCategories(
                        $selectedLang, $navRootId, $limit, $page, $search, $sort,
                        $seoFilter, $seoTag['available'] ? $seoTag['name'] : ''
                    )
                    : ['data' => [], 'total' => 0];
                $rawCategories = $result['data'];
                $total         = $result['total'];
                $categoryIds = array_column($rawCategories, 'id');
                $taggedIds   = $this->taggedIds('category', $categoryIds, $seoTag);
                $seoUrls     = $categoryIds ? $this->shopware->getSeoUrls($categoryIds, $selectedSc, $selectedLang) : [];
                $base        = $meta['domains'][$selectedSc][$selectedLang]['url'] ?? '';
                $storefrontDomain = $base;

            // Für alle anderen Sprachen dieses Sales Channels den Optimierungsstatus
            // nachladen, damit die Liste "✅ DE optimiert / ⚠️ EN fehlt" anzeigen kann.
            $domainLangIds = array_keys($meta['domains'][$selectedSc] ?? []);
            $otherLangStatuses = [];
            foreach ($domainLangIds as $otherLangId) {
                if ($otherLangId === $selectedLang) continue;
                $otherRaw = $this->shopware->getCategoriesByIds($otherLangId, $categoryIds);
                foreach ($otherRaw as $c) {
                    $b = $c;
                    $otherLangStatuses[$c['id']][$otherLangId] = [
                        'hasTitle' => ! empty($b['translated']['metaTitle']       ?? $b['metaTitle']       ?? ''),
                        'hasDesc'  => ! empty($b['translated']['metaDescription'] ?? $b['metaDescription'] ?? ''),
                    ];
                }
            }

            foreach ($rawCategories as $cat) {
                $a = $cat;
                $name  = $a['translated']['name']              ?? $a['name']              ?? '';
                $title = $a['translated']['metaTitle']         ?? $a['metaTitle']         ?? '';
                $desc  = $a['translated']['metaDescription']   ?? $a['metaDescription']   ?? '';

                $rows[] = [
                    'id'       => $cat['id'],
                    'name'     => $name,
                    'title'    => $title,
                    'metaDesc' => $desc,
                    'keywords' => $a['translated']['keywords']          ?? $a['keywords']          ?? '',
                    'description' => $a['translated']['description']   ?? $a['description']       ?? '',
                    'type'     => $a['type'] ?? 'page',
                    'seoTagged' => in_array($cat['id'], $taggedIds, true),
                    'url'      => isset($seoUrls[$cat['id']]) ? $base . '/' . ltrim($seoUrls[$cat['id']], '/') : '',
                    'langStatus' => $this->buildLangStatus(
                        $selectedLang, ! empty($title), ! empty($desc),
                        $otherLangStatuses[$cat['id']] ?? [], $meta['languages'], $domainLangIds
                    ),
                ];
            }
        }

        $isGerman     = $this->isGermanLanguage($meta['languages'][$selectedLang] ?? '');
        $customPrompt = $this->customPromptFor($project, $selectedLang, $isGerman);

        return view('seo.categories.index', array_merge($meta, compact(
            'project', 'rows', 'selectedSc', 'selectedLang', 'limit', 'salesChannels', 'storefrontDomain',
            'search', 'sort', 'isGerman', 'customPrompt', 'page', 'total', 'seoFilter', 'seoTag'
        )));
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            // Connection timeout or network error
            return view('seo.categories.index', [
                'project' => $project,
                'rows' => [],
                'selectedSc' => $selectedSc ?? '',
                'selectedLang' => $selectedLang ?? '',
                'limit' => $limit ?? 50,
                'page' => $page ?? 1,
                'total' => 0,
                'salesChannels' => [],
                'storefrontDomain' => '',
                'search' => $search ?? '',
                'sort' => $sort ?? 'name_asc',
                'isGerman' => true,
                'customPrompt' => $this->customPromptFor($project, $selectedLang ?? '', true),
                'connectionError' => 'Verbindung zum Shopware-Shop fehlgeschlagen. Bitte überprüfen Sie, ob der Shop erreichbar ist und die API-Zugangsdaten korrekt sind.',
                'languages' => [],
                'domainName' => $project->name ?? '',
                'domains' => [],
                'storefrontUrl' => ''
            ]);
        } catch (\Exception $e) {
            // Other errors
            return view('seo.categories.index', [
                'project' => $project,
                'rows' => [],
                'selectedSc' => $selectedSc ?? '',
                'selectedLang' => $selectedLang ?? '',
                'limit' => $limit ?? 50,
                'page' => $page ?? 1,
                'total' => 0,
                'salesChannels' => [],
                'storefrontDomain' => '',
                'search' => $search ?? '',
                'sort' => $sort ?? 'name_asc',
                'isGerman' => true,
                'customPrompt' => $this->customPromptFor($project, $selectedLang ?? '', true),
                'connectionError' => 'Fehler beim Laden der Kategorien: ' . $e->getMessage(),
                'languages' => [],
                'domainName' => $project->name ?? '',
                'domains' => [],
                'storefrontUrl' => ''
            ]);
        }
    }

    // ── Analyze ───────────────────────────────────────────────────────────────

    public function analyze(Request $request, SeoProject $project): JsonResponse
    {
        return $this->guardJson(function () use ($request, $project) {
            $this->bootProject($project);
            $url = $request->input('url', '');

            if (! filter_var($url, FILTER_VALIDATE_URL)) {
                return $this->err('Ungültige URL');
            }

            return $this->ok($this->scraper->scrapeCategory($url));
        });
    }

    // ── AI Generate ───────────────────────────────────────────────────────────

    public function generate(Request $request, SeoProject $project): JsonResponse
    {
        return $this->guardJson(function () use ($request, $project) {
            $this->bootProject($project);

            $v = $request->validate([
                'name'               => 'required|string|max:255',
                'content'            => 'nullable|string',
                'h1'                 => 'nullable|string',
                'existingKeywords'   => 'nullable|string',
                'customInstructions' => 'nullable|string|max:3000',
                'targetLang'         => 'nullable|string',
                'domain'             => 'nullable|string',
                'generate'           => 'required|array',
                'generate.*'         => 'in:title,desc,keywords,text',
            ]);

            $result = [];
            $tokens = 0;

            if (in_array('title', $v['generate']) || in_array('desc', $v['generate']) || in_array('keywords', $v['generate'])) {
                $meta = $this->getAi()->generateMeta(
                    entityName:         $v['name'],
                    entityType:         'category',
                    pageContent:        $v['content']          ?? '',
                    h1:                 $v['h1']               ?? '',
                    targetLanguage:     $v['targetLang']       ?? '',
                    storefrontDomain:   $v['domain']           ?? '',
                    customInstructions: $v['customInstructions'] ?? '',
                    existingKeywords:   $v['existingKeywords'] ?? '',
                );
                if (isset($meta['error'])) return $this->err($meta['error']);
                if (! in_array('title',    $v['generate'])) unset($meta['title']);
                if (! in_array('desc',     $v['generate'])) unset($meta['metaDesc']);
                if (! in_array('keywords', $v['generate'])) unset($meta['keywords']);
                $result = array_merge($result, $meta);
                $tokens += 400;
            }

            if (in_array('text', $v['generate'])) {
                $seo = $this->getAi()->generateSeoText(
                    entityName:         $v['name'],
                    entityType:         'category',
                    pageContent:        $v['content']          ?? '',
                    h1:                 $v['h1']               ?? '',
                    targetLanguage:     $v['targetLang']       ?? '',
                    customInstructions: $v['customInstructions'] ?? '',
                );
                if (isset($seo['error'])) return $this->err($seo['error']);
                $result = array_merge($result, $seo);
                $tokens += 1200;
            }

            $this->log('meta.generated', 'category', '', [], $tokens);

            return $this->ok($result);
        });
    }

    // ── Save ──────────────────────────────────────────────────────────────────

    public function save(Request $request, SeoProject $project): JsonResponse
    {
        return $this->guardJson(function () use ($request, $project) {
            $this->bootProject($project);

            $v = $request->validate([
                'categoryId' => 'required|string',
                'langId'     => 'required|string',
                'title'      => 'nullable|string|max:255',
                'metaDesc'   => 'nullable|string|max:500',
                'keywords'   => 'nullable|string|max:500',
                'seoText'    => 'nullable|string',
                'tag'        => 'sometimes|boolean',
            ]);

            $payload = array_filter([
                'metaTitle'       => strip_tags($v['title']    ?? ''),
                'metaDescription' => strip_tags($v['metaDesc'] ?? ''),
                'keywords'        => strip_tags($v['keywords'] ?? ''),
                'description'     => \App\Services\AiService::cleanSeoHtml($v['seoText'] ?? ''),
            ], fn($val) => $val !== '');

            $ok = $this->shopware->saveCategory($v['categoryId'], $v['langId'], $payload);
            if (! $ok) return $this->err('Shopware PATCH fehlgeschlagen', 500);

            $this->log('meta.saved', 'category', $v['categoryId'], $payload);

            $tagged = false; $tagError = null;
            if ($payload !== [] && ($v['tag'] ?? false)) {
                [$res, $tagError] = $this->tagSaved('category', [$v['categoryId']], $v['langId']);
                $tagged = $res[$v['categoryId']] ?? false;
            }

            return $this->ok(['tagged' => $tagged, 'tagError' => $tagError]);
        });
    }

    public function savePrompt(Request $request, SeoProject $project): JsonResponse
    {
        $v = $request->validate([
            'prompt' => 'nullable|string|max:5000',
            'langId' => 'nullable|string',
        ]);

        if (! empty($v['langId'])) {
            $prompts = $project->seo_prompts ?? [];
            $prompts[$v['langId']] = $v['prompt'] ?? '';
            $project->update(['seo_prompts' => $prompts]);
        } else {
            // Kein langId mitgeschickt (ältere Aufrufe) — Legacy-Feld als globalen Fallback pflegen.
            $project->update(['seo_prompt' => $v['prompt'] ?? '']);
        }

        return response()->json(['success' => true]);
    }
}
