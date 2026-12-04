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
 * Sammel-Speichern, Kategorie-Filter und Artikelnummern-Liste der Produktseite.
 */
class ProductBulkToolsTest extends TestCase
{
    private const LANG = 'lang0000000000000000000000000001';
    private const SC   = 'sc000000000000000000000000000001';
    private const ROOT = 'root0000000000000000000000000001';
    private const CAT  = 'cat00000000000000000000000000001';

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
            'name' => 'Shop Tester', 'email' => uniqid() . '@example.test', 'password' => 'unused',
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

    private function fakeShop(array $products = [], array $existingNumbers = []): void
    {
        Http::fake(function (HttpRequest $r) use ($products, $existingNumbers) {
            $url  = $r->url();
            $body = $r->data();
            return match (true) {
                str_ends_with($url, '/api/oauth/token')            => Http::response(['access_token' => 't', 'expires_in' => 600]),
                str_ends_with($url, '/search/language')            => Http::response(['data' => [['id' => self::LANG, 'name' => 'Deutsch']]]),
                str_ends_with($url, '/search/sales-channel')       => Http::response(['data' => [['id' => self::SC, 'name' => 'Storefront', 'navigationCategoryId' => self::ROOT]]]),
                str_ends_with($url, '/search/sales-channel-domain') => Http::response(['data' => [['salesChannelId' => self::SC, 'languageId' => self::LANG, 'url' => 'https://shop.test']]]),
                str_ends_with($url, '/search/category')            => Http::response(['data' => [
                    ['id' => self::ROOT, 'name' => 'Home', 'translated' => ['breadcrumb' => ['Home']]],
                    ['id' => self::CAT,  'name' => 'Heizkörper', 'translated' => ['breadcrumb' => ['Home', 'Heizung', 'Heizkörper']]],
                ]]),
                str_ends_with($url, '/search/seo-url')             => Http::response(['data' => []]),
                str_ends_with($url, '/search/product') && ($body['includes']['product'] ?? []) === ['id', 'productNumber']
                    => Http::response(['data' => array_map(fn ($n) => ['id' => md5($n), 'productNumber' => $n], $existingNumbers)]),
                str_ends_with($url, '/search/product')             => Http::response(['data' => $products, 'total' => count($products)]),
                default                                            => Http::response([], 204),
            };
        });
    }

    public function test_number_list_is_parsed_deduplicated_and_stored_in_session(): void
    {
        $this->actingAs($this->user)
            ->post(route('seo.products.numbers', $this->project), [
                'numbers_text' => "HK-1\r\nHK-2, HK-3;HK-1\t\n  HK-4  \n\n",
                'sc' => self::SC, 'lang' => self::LANG,
            ])
            ->assertRedirect(route('seo.products', ['project' => $this->project, 'sc' => self::SC, 'lang' => self::LANG, 'numbers' => 1]))
            ->assertSessionHas('seo.product_numbers.' . $this->project->id, ['HK-1', 'HK-2', 'HK-3', 'HK-4']);
    }

    public function test_number_list_over_500_is_rejected(): void
    {
        $text = implode("\n", array_map(fn ($i) => 'HK-' . $i, range(1, 501)));

        $this->actingAs($this->user)
            ->post(route('seo.products.numbers', $this->project), ['numbers_text' => $text])
            ->assertSessionHasErrors('numbers_text');
    }

    public function test_number_list_of_other_users_project_is_forbidden(): void
    {
        $other = User::forceCreate([
            'name' => 'Other', 'email' => uniqid() . '@example.test', 'password' => 'unused',
            'status' => 'active', 'email_verified_at' => now(), 'onboarding_completed_at' => now(),
        ]);
        Subscription::create([
            'user_id' => $other->id, 'subscription_plan_id' => SubscriptionPlan::first()->id,
            'status' => 'active', 'current_period_end' => now()->addMonth(),
        ]);

        $this->actingAs($other)
            ->post(route('seo.products.numbers', $this->project), ['numbers_text' => 'HK-1'])
            ->assertForbidden();
    }

    public function test_index_filters_by_category_and_number_list_and_reports_missing_numbers(): void
    {
        $this->fakeShop(
            products: [['id' => 'p1', 'name' => 'Heizkörper 1', 'productNumber' => 'HK-1', 'translated' => []]],
            existingNumbers: ['HK-1'],
        );

        $this->actingAs($this->user)
            ->withSession(['seo.product_numbers.' . $this->project->id => ['HK-1', 'HK-404']])
            ->get(route('seo.products', ['project' => $this->project, 'sc' => self::SC, 'lang' => self::LANG, 'cat' => self::CAT, 'numbers' => 1]))
            ->assertOk()
            ->assertSee('Heizung › Heizkörper')
            ->assertSee('Heizkörper 1')
            ->assertSee('1 nicht gefunden oder inaktiv')
            ->assertSee('HK-404');

        Http::assertSent(function (HttpRequest $r) {
            if (! str_ends_with($r->url(), '/search/product') || ! isset($r->data()['sort'])) return false;
            $filters = $r->data()['filter'];
            return in_array(['type' => 'equals', 'field' => 'categoriesRo.id', 'value' => self::CAT], $filters, true)
                && in_array(['type' => 'equalsAny', 'field' => 'productNumber', 'value' => ['HK-1', 'HK-404']], $filters, true)
                && $r->data()['limit'] === 500;
        });
    }

    public function test_unknown_category_id_is_ignored(): void
    {
        $this->fakeShop();

        $this->actingAs($this->user)
            ->get(route('seo.products', ['project' => $this->project, 'sc' => self::SC, 'lang' => self::LANG, 'cat' => 'nope']))
            ->assertOk();

        Http::assertNotSent(fn (HttpRequest $r) => str_contains(json_encode($r->data()), 'categoriesRo'));
    }

    public function test_save_batch_saves_each_product_and_clears_cache_once(): void
    {
        $this->fakeShop();

        $res = $this->actingAs($this->user)->postJson(route('seo.products.save-batch', $this->project), [
            'langId' => self::LANG,
            'items'  => [
                ['productId' => 'p1', 'title' => 'Titel 1', 'metaDesc' => 'Beschreibung 1', 'seoText' => '<p>Text</p>'],
                ['productId' => 'p2', 'title' => '<b>Titel 2</b>', 'metaDesc' => '', 'seoText' => ''],
            ],
        ]);

        $res->assertOk()->assertJson(['success' => true, 'results' => [
            ['productId' => 'p1', 'success' => true],
            ['productId' => 'p2', 'success' => true],
        ]]);

        Http::assertSent(fn (HttpRequest $r) => $r->method() === 'PATCH' && str_ends_with($r->url(), '/product/p1')
            && $r->data() === ['metaTitle' => 'Titel 1', 'metaDescription' => 'Beschreibung 1', 'description' => '<p>Text</p>']
            && $r->header('sw-language-id') === [self::LANG]);
        Http::assertSent(fn (HttpRequest $r) => $r->method() === 'PATCH' && str_ends_with($r->url(), '/product/p2')
            && $r->data() === ['metaTitle' => 'Titel 2']);
        $this->assertCount(1, Http::recorded(fn (HttpRequest $r) => str_ends_with($r->url(), '/_action/cache')));
    }

    public function test_save_batch_reports_failed_products_without_aborting_others(): void
    {
        Http::fake([
            'shop.test/api/oauth/token' => Http::response(['access_token' => 't', 'expires_in' => 600]),
            'shop.test/api/product/bad' => Http::response(['errors' => [['detail' => 'kaputt']]], 400),
            'shop.test/api/*'           => Http::response([], 204),
        ]);

        $this->actingAs($this->user)->postJson(route('seo.products.save-batch', $this->project), [
            'langId' => self::LANG,
            'items'  => [
                ['productId' => 'bad',  'title' => 'A'],
                ['productId' => 'good', 'title' => 'B'],
            ],
        ])->assertOk()->assertJson(['results' => [
            ['productId' => 'bad',  'success' => false],
            ['productId' => 'good', 'success' => true],
        ]]);
    }

    public function test_save_batch_rejects_more_than_25_items(): void
    {
        $this->fakeShop();
        $items = array_map(fn ($i) => ['productId' => 'p' . $i, 'title' => 'T'], range(1, 26));

        $this->actingAs($this->user)
            ->postJson(route('seo.products.save-batch', $this->project), ['langId' => self::LANG, 'items' => $items])
            ->assertStatus(422);

        Http::assertNotSent(fn (HttpRequest $r) => $r->method() === 'PATCH');
    }

    private function switchToStarter(string $status, ?string $trialEnds = null): void
    {
        $starter = SubscriptionPlan::firstOrCreate(['slug' => 'starter'], ['name' => 'Starter', 'price_monthly' => 19, 'features' => ['seo_products']]);
        $this->user->activeSubscription()->update([
            'subscription_plan_id' => $starter->id, 'status' => $status,
            'trial_ends_at' => $trialEnds ? now()->modify($trialEnds) : null,
        ]);
        $this->user->unsetRelation('activeSubscription');
    }

    public function test_starter_plan_cannot_use_batch_functions(): void
    {
        $this->switchToStarter('active');
        $this->fakeShop(products: [['id' => 'p1', 'name' => 'Heizkörper 1', 'productNumber' => 'HK-1', 'translated' => []]]);

        $this->assertNull($this->user->fresh()->batchAccess());

        $this->actingAs($this->user)
            ->postJson(route('seo.products.save-batch', $this->project), ['langId' => self::LANG, 'items' => [['productId' => 'p1', 'title' => 'T']]])
            ->assertForbidden();
        Http::assertNotSent(fn (HttpRequest $r) => $r->method() === 'PATCH');

        $this->actingAs($this->user)
            ->get(route('seo.products', ['project' => $this->project, 'sc' => self::SC, 'lang' => self::LANG]))
            ->assertOk()
            ->assertSee('Alle optimieren · ab Professional')
            ->assertDontSee('id="saveAllBar"', false)
            ->assertDontSee('onclick="generateAll()"', false);
    }

    public function test_starter_trial_can_use_batch_functions_with_hint(): void
    {
        $this->switchToStarter('trial', '+3 days');
        $this->fakeShop(products: [['id' => 'p1', 'name' => 'Heizkörper 1', 'productNumber' => 'HK-1', 'translated' => []]]);

        $this->assertSame('trial', $this->user->fresh()->batchAccess());

        $this->actingAs($this->user)
            ->postJson(route('seo.products.save-batch', $this->project), ['langId' => self::LANG, 'items' => [['productId' => 'p1', 'title' => 'T']]])
            ->assertOk();

        $this->actingAs($this->user)
            ->get(route('seo.products', ['project' => $this->project, 'sc' => self::SC, 'lang' => self::LANG]))
            ->assertOk()
            ->assertSee('onclick="generateAll()"', false)
            ->assertSee('id="saveAllBar"', false)
            ->assertSee('Batch in der Testphase frei');
    }

    public function test_pro_plan_has_batch_without_trial_hint(): void
    {
        $this->fakeShop();
        $this->assertSame('plan', $this->user->batchAccess());

        $this->actingAs($this->user)
            ->get(route('seo.products', ['project' => $this->project, 'sc' => self::SC, 'lang' => self::LANG]))
            ->assertOk()
            ->assertSee('onclick="generateAll()"', false)
            ->assertDontSee('Batch in der Testphase frei');
    }

    public function test_migration_adds_bulk_generate_to_pro_and_agency_only(): void
    {
        $starter = SubscriptionPlan::firstOrCreate(['slug' => 'starter'], ['name' => 'Starter', 'price_monthly' => 19, 'features' => ['seo_products']]);
        $agency  = SubscriptionPlan::firstOrCreate(['slug' => 'agency'], ['name' => 'Agency', 'price_monthly' => 149, 'features' => ['seo_products', 'csv_import']]);
        $migration = require database_path('migrations/2026_12_04_000001_add_bulk_generate_feature_to_plans.php');

        $migration->up();
        $migration->up(); // idempotent

        $this->assertSame(['seo_products', 'csv_import', 'bulk_generate'], $agency->fresh()->features);
        $this->assertSame(['seo_products', 'bulk_generate'], SubscriptionPlan::where('slug', 'pro')->first()->features);
        $this->assertSame(['seo_products'], $starter->fresh()->features);

        $migration->down();
        $this->assertSame(['seo_products', 'csv_import'], $agency->fresh()->features);
    }
}
