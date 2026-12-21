<?php

use App\Models\ApiCredential;
use App\Models\SeoProject;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;

/**
 * SEOmaster-Tag ("SEOmaster DE"): Setzen beim Speichern, Filter optimiert/offen,
 * Vererbung bei Varianten und fehlende Shopware-Rechte.
 */
class ProductSeoTagTest extends TestCase
{
    private const LANG = 'lang0000000000000000000000000001';
    private const SC   = 'sc000000000000000000000000000001';
    private const TAG  = 'tag00000000000000000000000000001';

    private User $user;
    private SeoProject $project;

    public function createApplication()
    {
        $app = require __DIR__ . '/../bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();
        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            '2024_01_01_000001_create_users_table.php',
            '2024_01_01_000002_create_api_credentials_table.php',
            '2024_01_01_000003_create_subscriptions_table.php',
            '2024_01_01_000004_create_seo_tables.php',
            '2024_01_01_000005_add_onboarding_to_users_table.php',
            '2026_02_25_210346_create_permission_tables.php',
            '2026_10_31_000001_allow_pending_subscriptions.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }

        $this->user = User::forceCreate([
            'name' => 'Tag Tester', 'email' => uniqid() . '@example.test', 'password' => 'unused',
            'status' => 'active', 'email_verified_at' => now(), 'onboarding_completed_at' => now(),
        ]);
        $plan = SubscriptionPlan::firstOrCreate(['slug' => 'pro'], ['name' => 'Pro', 'price_monthly' => 49, 'features' => ['seo_products', 'bulk_generate']]);
        Subscription::create([
            'user_id' => $this->user->id, 'subscription_plan_id' => $plan->id,
            'status' => 'active', 'current_period_end' => now()->addMonth(),
        ]);
        $credential = ApiCredential::create([
            'user_id' => $this->user->id, 'provider' => 'shopware', 'label' => 'Shop',
            'credentials' => ['shop_url' => 'https://shop.test', 'client_id' => 'id', 'client_secret' => 'secret'],
            'is_active' => true,
        ]);
        $this->project = SeoProject::forceCreate([
            'user_id' => $this->user->id, 'name' => 'Testshop',
            'shopware_credential_id' => $credential->id, 'shopware_url' => 'https://shop.test',
        ]);
    }

    /**
     * @param ?string $existingTag  ID des vorhandenen Tags "SEOmaster DE" (null = existiert noch nicht)
     * @param bool    $tagForbidden Integration darf keine Tags lesen/anlegen (403)
     * @param array   $listProducts Produkte für die Listenansicht
     * @param array   $ownTags      id => ['parentId' => ?, 'tagIds' => [...]] – eigene Tags (ohne Vererbung)
     * @param array   $taggedIds    IDs, die (inkl. Vererbung) den SEOmaster-Tag tragen
     */
    private function fakeShop(?string $existingTag = null, bool $tagForbidden = false, array $listProducts = [], array $ownTags = [], array $taggedIds = [], array $listCategories = []): void
    {
        $forbidden = Http::response(['errors' => [['status' => '403', 'code' => 'FRAMEWORK__MISSING_PRIVILEGE_ERROR',
            'detail' => json_encode(['message' => 'Missing privilege', 'missingPrivileges' => ['tag:read']])]]], 403);

        // Eigene Tags kommen über die Verknüpfung "tags" (tagIds ist in der Admin-API lesegeschützt).
        $withOwnTags = fn (array $ids) => array_values(array_filter(array_map(function ($id) use ($ownTags) {
            if (! isset($ownTags[$id])) return null;
            $e = ['id' => $id, 'tags' => array_map(fn ($t) => ['id' => $t], $ownTags[$id]['tagIds'] ?? [])];
            if (array_key_exists('parentId', $ownTags[$id])) $e['parentId'] = $ownTags[$id]['parentId'];
            return $e;
        }, $ids)));
        $hasTagFilter = fn (array $body) => str_contains(json_encode($body['filter'] ?? []), '"tags.id"');

        Http::fake(function (HttpRequest $r) use ($existingTag, $tagForbidden, $listProducts, $listCategories, $withOwnTags, $taggedIds, $hasTagFilter, $forbidden) {
            $url  = $r->url();
            $body = $r->data();
            $entitySearch = str_ends_with($url, '/search/product') || str_ends_with($url, '/search/category');
            return match (true) {
                str_ends_with($url, '/api/oauth/token')             => Http::response(['access_token' => 't', 'expires_in' => 600]),
                str_ends_with($url, '/search/language') && isset($body['ids'])
                    => Http::response(['data' => [['id' => self::LANG, 'name' => 'Deutsch', 'locale' => ['code' => 'de-DE']]]]),
                str_ends_with($url, '/search/language')             => Http::response(['data' => [['id' => self::LANG, 'name' => 'Deutsch']]]),
                str_ends_with($url, '/search/sales-channel')        => Http::response(['data' => [['id' => self::SC, 'name' => 'Storefront', 'navigationCategoryId' => 'root']]]),
                str_ends_with($url, '/search/sales-channel-domain') => Http::response(['data' => [['salesChannelId' => self::SC, 'languageId' => self::LANG, 'url' => 'https://shop.test']]]),
                $entitySearch && $hasTagFilter($body) => $tagForbidden ? $forbidden : Http::response(['data' => array_map(
                    fn ($id) => ['id' => $id], array_values(array_intersect($body['filter'][0]['value'], $taggedIds))
                )]),
                $entitySearch && isset($body['ids'])  => $tagForbidden ? $forbidden : Http::response(['data' => $withOwnTags($body['ids'])]),
                str_ends_with($url, '/search/category')             => Http::response(['data' => $listCategories, 'total' => count($listCategories)]),
                str_ends_with($url, '/search/seo-url')              => Http::response(['data' => []]),
                str_ends_with($url, '/search/tag')                  => $tagForbidden ? $forbidden
                    : Http::response(['data' => $existingTag ? [['id' => $existingTag, 'name' => 'SEOmaster DE']] : []]),
                str_ends_with($url, '/api/tag')                     => $tagForbidden ? $forbidden : Http::response([], 204),
                str_ends_with($url, '/search/product')              => Http::response(['data' => $listProducts, 'total' => count($listProducts)]),
                default                                             => Http::response([], 204),
            };
        });
    }

    private function tagPatches(): array
    {
        return Http::recorded(fn (HttpRequest $r) => $r->method() === 'PATCH' && array_key_exists('tags', $r->data()))
            ->map(fn ($pair) => [basename($pair[0]->url()), $pair[0]->data()])
            ->values()->all();
    }

    public function test_save_creates_tag_and_adds_it_to_product(): void
    {
        $this->fakeShop(existingTag: null, ownTags: ['p1' => ['parentId' => null, 'tagIds' => ['other']]]);

        $this->actingAs($this->user)->postJson(route('seo.products.save', $this->project), [
            'productId' => 'p1', 'langId' => self::LANG, 'title' => 'Neuer Titel', 'tag' => true,
        ])->assertOk()->assertJson(['success' => true, 'tagged' => true, 'tagError' => null]);

        Http::assertSent(fn (HttpRequest $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/api/tag')
            && $r->data()['name'] === 'SEOmaster DE' && strlen($r->data()['id']) === 32);
        $createdId = Http::recorded(fn (HttpRequest $r) => str_ends_with($r->url(), '/api/tag'))->first()[0]->data()['id'];

        // Nur den neuen Tag hinzufügen – vorhandene Tags bleiben (Shopware ergänzt Zuordnungen).
        $this->assertSame([['p1', ['tags' => [['id' => $createdId]]]]], $this->tagPatches());
    }

    public function test_variant_inheriting_tags_keeps_parent_tags(): void
    {
        $this->fakeShop(existingTag: self::TAG, ownTags: [
            'v1'     => ['parentId' => 'parent', 'tagIds' => []],
            'parent' => ['parentId' => null, 'tagIds' => ['bio', 'neu']],
        ]);

        $this->actingAs($this->user)->postJson(route('seo.products.save', $this->project), [
            'productId' => 'v1', 'langId' => self::LANG, 'metaDesc' => 'Neu', 'tag' => true,
        ])->assertOk()->assertJson(['tagged' => true]);

        Http::assertNotSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/api/tag'));
        $this->assertSame([['v1', ['tags' => [['id' => 'bio'], ['id' => 'neu'], ['id' => self::TAG]]]]], $this->tagPatches());
        // Eigene Tags ohne Vererbung über die Verknüpfung lesen.
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/search/product') && ($r->data()['ids'] ?? null) === ['v1']
            && isset($r->data()['associations']['tags']) && $r->header('sw-inheritance') === []);
    }

    public function test_already_tagged_product_is_not_patched_again(): void
    {
        $this->fakeShop(existingTag: self::TAG, ownTags: ['p1' => ['parentId' => null, 'tagIds' => [self::TAG]]]);

        $this->actingAs($this->user)->postJson(route('seo.products.save', $this->project), [
            'productId' => 'p1', 'langId' => self::LANG, 'title' => 'X', 'tag' => true,
        ])->assertJson(['tagged' => true]);

        $this->assertSame([], $this->tagPatches());
    }

    public function test_save_without_tag_option_does_not_touch_tags(): void
    {
        $this->fakeShop(existingTag: self::TAG);

        $this->actingAs($this->user)->postJson(route('seo.products.save', $this->project), [
            'productId' => 'p1', 'langId' => self::LANG, 'title' => 'X',
        ])->assertJson(['success' => true, 'tagged' => false]);

        Http::assertNotSent(fn (HttpRequest $r) => str_contains($r->url(), 'tag'));
    }

    public function test_missing_tag_privilege_keeps_save_successful_and_reports_it(): void
    {
        $this->fakeShop(tagForbidden: true, ownTags: ['p1' => ['parentId' => null, 'tagIds' => []]]);

        $res = $this->actingAs($this->user)->postJson(route('seo.products.save', $this->project), [
            'productId' => 'p1', 'langId' => self::LANG, 'title' => 'X', 'tag' => true,
        ])->assertOk()->assertJson(['success' => true, 'tagged' => false]);

        $this->assertStringContainsString('tag:read', $res->json('tagError'));
        Http::assertSent(fn (HttpRequest $r) => $r->method() === 'PATCH' && $r->data() === ['metaTitle' => 'X']);
        $this->assertSame([], $this->tagPatches());
        // Keine Wiederholungen bei 403: genau ein Versuch.
        $this->assertCount(1, Http::recorded(fn (HttpRequest $r) => str_ends_with($r->url(), '/search/tag')));
    }

    public function test_save_batch_tags_only_changed_products_in_one_go(): void
    {
        $this->fakeShop(existingTag: self::TAG, ownTags: [
            'p1' => ['parentId' => null, 'tagIds' => []],
            'p2' => ['parentId' => null, 'tagIds' => []],
        ]);

        $this->actingAs($this->user)->postJson(route('seo.products.save-batch', $this->project), [
            'langId' => self::LANG, 'tag' => true,
            'items'  => [['productId' => 'p1', 'title' => 'A'], ['productId' => 'p2']],
        ])->assertOk()->assertJson(['results' => [
            ['productId' => 'p1', 'success' => true, 'tagged' => true],
            ['productId' => 'p2', 'success' => true, 'tagged' => false],
        ]]);

        $this->assertSame([['p1', ['tags' => [['id' => self::TAG]]]]], $this->tagPatches());
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/search/product') && ($r->data()['ids'] ?? null) === ['p1']);
    }

    public function test_index_shows_badge_and_filters_open_products(): void
    {
        $this->fakeShop(existingTag: self::TAG, taggedIds: ['p1'], listProducts: [
            ['id' => 'p1', 'name' => 'Getaggt', 'productNumber' => 'A-1', 'translated' => []],
            ['id' => 'p2', 'name' => 'Offen',   'productNumber' => 'A-2', 'translated' => []],
        ]);

        $html = $this->actingAs($this->user)
            ->get(route('seo.products', ['project' => $this->project, 'sc' => self::SC, 'lang' => self::LANG, 'seo' => 'open']))
            ->assertOk()
            ->assertSee('Tag „SEOmaster DE“ setzen')
            ->assertSee('<option value="open" selected>Nicht optimiert</option>', false)
            ->getContent();

        $this->assertStringContainsString('id="tagbadge-0" title="In Shopware mit diesem Tag als optimiert markiert"
              style="">', $html);
        $this->assertStringContainsString('id="tagbadge-1" title="In Shopware mit diesem Tag als optimiert markiert"
              style="display:none">', $html);

        // Getaggte Produkte inkl. Vererbung (sw-inheritance) über den Filter tags.id ermittelt.
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/search/product')
            && $r->header('sw-inheritance') === ['true']
            && ($r->data()['filter'] ?? null) === [
                ['type' => 'equalsAny', 'field' => 'id', 'value' => ['p1', 'p2']],
                ['type' => 'equals', 'field' => 'tags.id', 'value' => self::TAG],
            ]);

        Http::assertSent(function (HttpRequest $r) {
            if (! str_ends_with($r->url(), '/search/product') || ! isset($r->data()['sort'])) return false;
            return in_array(['type' => 'not', 'operator' => 'or', 'queries' => [
                ['type' => 'equals', 'field' => 'tags.name', 'value' => 'SEOmaster DE'],
            ]], $r->data()['filter'], true);
        });
    }

    public function test_index_without_tag_privilege_still_lists_products_and_explains(): void
    {
        $this->fakeShop(tagForbidden: true, listProducts: [
            ['id' => 'p1', 'name' => 'Produkt', 'productNumber' => 'A-1', 'translated' => []],
        ]);

        $this->actingAs($this->user)
            ->get(route('seo.products', ['project' => $this->project, 'sc' => self::SC, 'lang' => self::LANG, 'seo' => 'done']))
            ->assertOk()
            ->assertSee('Produkt')
            ->assertSee('darf keine Tags lesen (tag:read)')
            ->assertSee('<input type="checkbox" id="opt-tag" disabled>', false);

        Http::assertNotSent(fn (HttpRequest $r) => str_contains(json_encode($r->data()), 'tags.name'));
    }

    // ── Kategorien ────────────────────────────────────────────────────────────

    public function test_category_save_adds_tag_without_parent_handling(): void
    {
        $this->fakeShop(existingTag: self::TAG, ownTags: ['c1' => ['tagIds' => ['vorhanden']]]);

        $this->actingAs($this->user)->postJson(route('seo.categories.save', $this->project), [
            'categoryId' => 'c1', 'langId' => self::LANG, 'keywords' => 'käse, allgäu', 'tag' => true,
        ])->assertOk()->assertJson(['success' => true, 'tagged' => true, 'tagError' => null]);

        $this->assertSame([['c1', ['tags' => [['id' => self::TAG]]]]], $this->tagPatches());
        Http::assertSent(fn (HttpRequest $r) => $r->method() === 'PATCH' && str_ends_with($r->url(), '/category/c1')
            && $r->data() === ['keywords' => 'käse, allgäu']);
    }

    public function test_category_save_without_tag_option_does_not_touch_tags(): void
    {
        $this->fakeShop(existingTag: self::TAG);

        $this->actingAs($this->user)->postJson(route('seo.categories.save', $this->project), [
            'categoryId' => 'c1', 'langId' => self::LANG, 'title' => 'X',
        ])->assertJson(['success' => true, 'tagged' => false]);

        Http::assertNotSent(fn (HttpRequest $r) => str_contains($r->url(), 'tag'));
    }

    public function test_category_index_shows_badge_and_filters_done(): void
    {
        $this->fakeShop(existingTag: self::TAG, taggedIds: ['c2'], listCategories: [
            ['id' => 'c1', 'name' => 'Käse',   'translated' => [], 'type' => 'page'],
            ['id' => 'c2', 'name' => 'Butter', 'translated' => [], 'type' => 'page'],
        ]);

        $html = $this->actingAs($this->user)
            ->get(route('seo.categories', ['project' => $this->project, 'sc' => self::SC, 'lang' => self::LANG, 'seo' => 'done']))
            ->assertOk()
            ->assertSee('<option value="done" selected>Optimiert (Tag)</option>', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/id="tagbadge-0"[^>]*\s+style="display:none"/', $html);
        $this->assertMatchesRegularExpression('/id="tagbadge-1"[^>]*\s+style=""/', $html);
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/search/category') && isset($r->data()['sort'])
            && in_array(['type' => 'equals', 'field' => 'tags.name', 'value' => 'SEOmaster DE'], $r->data()['filter'], true));
    }

    public function test_category_index_without_tag_privilege_lists_categories(): void
    {
        $this->fakeShop(tagForbidden: true, listCategories: [['id' => 'c1', 'name' => 'Käse', 'translated' => [], 'type' => 'page']]);

        $this->actingAs($this->user)
            ->get(route('seo.categories', ['project' => $this->project, 'sc' => self::SC, 'lang' => self::LANG, 'seo' => 'open']))
            ->assertOk()
            ->assertSee('Käse')
            ->assertSee('darf keine Tags lesen (tag:read)');

        Http::assertNotSent(fn (HttpRequest $r) => str_contains(json_encode($r->data()), 'tags.'));
    }
}
