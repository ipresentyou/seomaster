<?php

namespace App\Http\Controllers\Seo;

use App\Http\Controllers\Controller;
use App\Models\SeoActivityLog;
use App\Models\SeoProject;
use App\Services\AiService;
use App\Services\ShopwareService;
use Illuminate\Http\JsonResponse;

abstract class BaseSeoController extends Controller
{
    protected SeoProject $project;
    protected ShopwareService $shopware;
    private ?AiService $ai = null;

    // ── Boot ──────────────────────────────────────────────────────────────────

    protected function bootProject(SeoProject $project): void
    {
        // Authorize: project must belong to the authenticated user
        abort_unless($project->user_id === auth()->id(), 403);

        $this->project  = $project;
        $this->shopware = ShopwareService::forProject($project);
        // AI is initialized lazily via getAi() — avoids 500 on pages that don't need it
    }

    protected function getAi(): AiService
    {
        return $this->ai ??= AiService::forUser(auth()->id());
    }

    // ── Activity Log ──────────────────────────────────────────────────────────

    protected function log(
        string $action,
        string $entityType,
        string $entityId,
        array  $payload = [],
        int    $tokens  = 0
    ): void {
        SeoActivityLog::record(
            userId:     auth()->id(),
            projectId:  $this->project->id,
            action:     $action,
            entityType: $entityType,
            entityId:   $entityId,
            payload:    $payload,
            tokens:     $tokens,
        );
    }

    /** 403-Antwort, wenn der Tarif keine Batch-Funktionen enthält, sonst null. */
    protected function denyWithoutBatch(): ?JsonResponse
    {
        return auth()->user()?->canUseBatch()
            ? null
            : $this->err('Batch-Funktionen sind ab dem Tarif Professional verfügbar.', 403);
    }

    // ── JSON helpers ──────────────────────────────────────────────────────────

    protected function ok(array $data = []): JsonResponse
    {
        return response()->json(array_merge(['success' => true], $data));
    }

    protected function err(string $message, int $status = 422): JsonResponse
    {
        return response()->json(['success' => false, 'error' => $message], $status);
    }

    /**
     * Heuristic for picking a German vs. English default AI prompt template
     * based on the selected Shopware language's display name.
     */
    protected function isGermanLanguage(string $langName): bool
    {
        return str_contains(mb_strtolower($langName), 'deutsch') || str_contains(mb_strtolower($langName), 'german');
    }

    /**
     * Builds the per-language "already optimized?" status list for one row,
     * so the list view can show at a glance which configured storefront
     * languages (e.g. DE/EN) still need Meta-Title/-Description.
     *
     * @param array<string> $domainLangIds  All language IDs with a storefront domain for this sales channel.
     * @param array<string,array{hasTitle:bool,hasDesc:bool}> $otherStatuses  Precomputed status for this entity, keyed by langId (excluding the currently selected language).
     */
    protected function buildLangStatus(
        string $selectedLang,
        bool $hasTitle,
        bool $hasDesc,
        array $otherStatuses,
        array $languageNames,
        array $domainLangIds
    ): array {
        $statuses = [];
        foreach ($domainLangIds as $langId) {
            $statuses[$langId] = $langId === $selectedLang
                ? ['langId' => $langId, 'name' => $languageNames[$langId] ?? $langId, 'hasTitle' => $hasTitle, 'hasDesc' => $hasDesc, 'isCurrent' => true]
                : ['langId' => $langId, 'name' => $languageNames[$langId] ?? $langId, 'hasTitle' => $otherStatuses[$langId]['hasTitle'] ?? false, 'hasDesc' => $otherStatuses[$langId]['hasDesc'] ?? false, 'isCurrent' => false];
        }

        return $statuses;
    }

    /**
     * Custom AI prompt to show/use for the selected language. The legacy,
     * pre-multilingual seo_prompt field only applies as a fallback for German —
     * it was almost always written in that context (often with German-domain-
     * specific text baked in), so silently reusing it for every other language
     * would leak German instructions into non-German generations.
     */
    protected function customPromptFor(SeoProject $project, string $langId, bool $isGerman): ?string
    {
        if (array_key_exists($langId, $project->seo_prompts ?? [])) {
            return $project->seo_prompts[$langId] ?: null;
        }

        return $isGerman ? $project->seo_prompt : null;
    }

    /**
     * Runs an AJAX action and guarantees a JSON response even on failure —
     * without this, an uncaught exception (e.g. an expired Shopware token)
     * renders Laravel's HTML error page, which breaks the frontend's
     * `res.json()` call ("unexpected character at line 1 column 1").
     */
    protected function guardJson(\Closure $fn): JsonResponse
    {
        try {
            return $fn();
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->err(collect($e->errors())->flatten()->first() ?? 'Ungültige Eingabe.', 422);
        } catch (\Illuminate\Http\Client\ConnectionException) {
            return $this->err('Verbindung zum Shop fehlgeschlagen. Bitte später erneut versuchen.', 502);
        } catch (\App\Exceptions\AiDailyLimitReached $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage(), 'limitReached' => true], 429);
        } catch (\RuntimeException $e) {
            return $this->err($e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return $this->err('Unerwarteter Fehler: ' . $e->getMessage(), 500);
        }
    }

    // ── Shared page-data builder ──────────────────────────────────────────────

    /**
     * Normalise Shopware language map + domain map for the index views.
     */
    protected function buildPageMeta(string $selectedSc, string $selectedLang): array
    {
        $languages    = $this->shopware->getLanguages();
        $salesChannels = $this->shopware->getSalesChannels();
        $domains      = $this->shopware->getDomains();

        // Nur Verkaufskanäle mit Storefront-Domain anbieten: Datenfeeds oder
        // Kanäle ohne Domain haben weder Sprachen noch SEO-URLs. Sonst würde
        // z. B. ein Feed als erster Kanal vorausgewählt und die Liste bliebe leer.
        $withDomains = array_intersect_key($salesChannels ?? [], array_filter($domains));
        if ($withDomains) {
            $salesChannels = $withDomains;
        }

        // Kanal mit der Shopware-Systemsprache zuerst (vorausgewählt) und darin
        // die Systemsprache vorn: Länderkanäle wie AT/CH nutzen meist nur
        // erbende Sprachvarianten, gepflegt wird in der Grundsprache.
        $systemLang = '2fbb5fe2e29a4d70aa5854ce7ce3e20b'; // Shopware Defaults::LANGUAGE_SYSTEM
        uksort($salesChannels, fn ($a, $b) => (int) isset($domains[$b][$systemLang]) <=> (int) isset($domains[$a][$systemLang]));
        foreach ($domains as $scId => $langs) {
            if (isset($langs[$systemLang])) {
                $domains[$scId] = [$systemLang => $langs[$systemLang]] + $langs;
            }
        }

        // Auto-select first SC/lang if none given (for initial page load)
        $sc   = $selectedSc   ?: (string) array_key_first($salesChannels ?? []);
        $lang = $selectedLang ?: (string) array_key_first($domains[$sc] ?? []);

        $storefrontUrl = $domains[$sc][$lang]['url'] ?? '';
        $domainName    = parse_url($storefrontUrl, PHP_URL_HOST) ?: 'Your Store';
        $domainName    = preg_replace('/^www\./', '', $domainName);

        return compact('languages', 'salesChannels', 'domains', 'storefrontUrl', 'domainName');
    }

    // ── SEOmaster-Tag ─────────────────────────────────────────────────────────

    /** Name, ID und Verfügbarkeit des SEOmaster-Tags für diese Sprache. */
    protected function seoTagInfo(string $langId): array
    {
        $name = $this->shopware->seoTagName($langId);
        try {
            return ['name' => $name, 'id' => $this->shopware->findTagId($name), 'available' => true, 'missing' => []];
        } catch (\App\Services\ShopwarePermissionException $e) {
            return ['name' => $name, 'id' => null, 'available' => false, 'missing' => $e->missingPrivileges];
        } catch (\Throwable) {
            return ['name' => $name, 'id' => null, 'available' => false, 'missing' => []];
        }
    }

    /** IDs (aus $ids), die den SEOmaster-Tag tragen; leer, wenn es den Tag (noch) nicht gibt. */
    protected function taggedIds(string $entity, array $ids, array $seoTag): array
    {
        if (! $ids || ! $seoTag['available'] || $seoTag['id'] === null) return [];
        try {
            return $this->shopware->taggedIds($entity, $ids, $seoTag['id']);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Setzt den SEOmaster-Tag der Sprache. Ein Fehler hier macht das Speichern
     * nicht rückgängig, sondern wird nur gemeldet.
     *
     * @return array{0: array<string,bool>, 1: ?string}
     */
    protected function tagSaved(string $entity, array $ids, string $langId): array
    {
        try {
            $tagId = $this->shopware->ensureTagId($this->shopware->seoTagName($langId));
            $res   = $this->shopware->addTag($entity, $ids, $tagId);
            $error = in_array(false, $res, true) ? 'Tag konnte nicht überall gesetzt werden.' : null;
            return [$res, $error];
        } catch (\App\Services\ShopwarePermissionException $e) {
            $missing = implode(', ', $e->missingPrivileges) ?: 'Tags lesen/anlegen';
            return [array_fill_keys($ids, false), "Gespeichert, aber Tag nicht gesetzt: Der Shopware-Integration fehlen Rechte ({$missing})."];
        } catch (\Throwable $e) {
            \Log::warning('SEOmaster-Tag fehlgeschlagen', ['entity' => $entity, 'error' => $e->getMessage()]);
            return [array_fill_keys($ids, false), 'Gespeichert, aber Tag konnte nicht gesetzt werden.'];
        }
    }
}
