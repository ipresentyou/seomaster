<?php

use App\Models\ApiCredential;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;

class ApiCredentialEditTest extends TestCase
{
    private User $user;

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
            '2026_05_29_000001_create_invoices_table.php',
            '2026_05_29_000002_add_billing_fields_to_users_table.php',
            '2026_10_30_000001_add_trial_feedback.php',
            '2026_10_31_000001_allow_pending_subscriptions.php',
            '2026_11_02_000001_link_invoices_to_payments.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->user = $this->makeUser();
    }

    private function makeUser(): User
    {
        return User::forceCreate([
            'name' => 'Cred Tester', 'email' => uniqid() . '@example.test', 'password' => 'unused',
            'status' => 'active', 'email_verified_at' => now(), 'onboarding_completed_at' => now(),
        ]);
    }

    private function shopwareCred(?User $user = null, string $label = 'Hofversand'): ApiCredential
    {
        return ($user ?? $this->user)->apiCredentials()->create([
            'provider' => 'shopware', 'label' => $label,
            'credentials' => ['shop_url' => 'https://shop.test', 'client_id' => 'SWIAOLD', 'client_secret' => 'old-secret'],
        ]);
    }

    public function test_store_with_label_of_deleted_credential_restores_it(): void
    {
        $cred = $this->shopwareCred();
        $cred->delete();

        $this->actingAs($this->user)->post('/credentials', [
            'provider' => 'shopware', 'label' => 'Hofversand',
            'credentials' => ['shop_url' => 'https://shop.test', 'client_id' => ' SWIANEW ', 'client_secret' => "new-secret\n"],
        ])->assertRedirect(route('credentials.index'))->assertSessionHasNoErrors();

        $fresh = ApiCredential::find($cred->id);
        $this->assertNotNull($fresh);
        $this->assertSame('SWIANEW', $fresh->getCredential('client_id'));
        $this->assertSame('new-secret', $fresh->getCredential('client_secret'));
        $this->assertSame(1, ApiCredential::withTrashed()->count());
    }

    public function test_store_with_existing_label_overwrites(): void
    {
        $cred = $this->shopwareCred();
        $cred->update(['last_test_ok' => false, 'last_tested_at' => now()]);

        $this->actingAs($this->user)->post('/credentials', [
            'provider' => 'shopware', 'label' => 'Hofversand',
            'credentials' => ['shop_url' => 'https://shop.test', 'client_id' => 'SWIANEW', 'client_secret' => 'new-secret'],
        ])->assertRedirect(route('credentials.index'));

        $fresh = $cred->fresh();
        $this->assertSame('new-secret', $fresh->getCredential('client_secret'));
        $this->assertNull($fresh->last_test_ok);
        $this->assertSame(1, ApiCredential::count());
    }

    public function test_edit_page_shows_values_but_not_secret(): void
    {
        $cred = $this->shopwareCred();
        $this->actingAs($this->user)->get("/credentials/{$cred->id}/edit")
            ->assertOk()
            ->assertSee('SWIAOLD')
            ->assertSee('https://shop.test')
            ->assertDontSee('old-secret');
    }

    public function test_update_with_empty_secret_keeps_secret(): void
    {
        $cred = $this->shopwareCred();
        $this->actingAs($this->user)->put("/credentials/{$cred->id}", [
            'label' => 'Hofversand Live',
            'credentials' => ['shop_url' => 'https://shop2.test', 'client_id' => 'SWIANEW', 'client_secret' => ''],
        ])->assertRedirect(route('credentials.index'))->assertSessionHasNoErrors();

        $fresh = $cred->fresh();
        $this->assertSame('Hofversand Live', $fresh->label);
        $this->assertSame('https://shop2.test', $fresh->getCredential('shop_url'));
        $this->assertSame('SWIANEW', $fresh->getCredential('client_id'));
        $this->assertSame('old-secret', $fresh->getCredential('client_secret'));
    }

    public function test_update_replaces_secret_and_resets_test_status(): void
    {
        $cred = $this->shopwareCred();
        $cred->update(['last_test_ok' => false, 'last_tested_at' => now()]);

        $this->actingAs($this->user)->put("/credentials/{$cred->id}", [
            'label' => 'Hofversand',
            'credentials' => ['shop_url' => 'https://shop.test', 'client_id' => 'SWIAOLD', 'client_secret' => ' brand-new '],
        ])->assertSessionHasNoErrors();

        $fresh = $cred->fresh();
        $this->assertSame('brand-new', $fresh->getCredential('client_secret'));
        $this->assertNull($fresh->last_test_ok);
    }

    public function test_update_requires_non_secret_fields(): void
    {
        $cred = $this->shopwareCred();
        $this->actingAs($this->user)->from("/credentials/{$cred->id}/edit")->put("/credentials/{$cred->id}", [
            'label' => 'Hofversand',
            'credentials' => ['shop_url' => '', 'client_id' => 'SWIAOLD', 'client_secret' => ''],
        ])->assertSessionHasErrors('credentials.shop_url');

        $this->assertSame('https://shop.test', $cred->fresh()->getCredential('shop_url'));
    }

    public function test_update_rejects_label_of_other_active_credential(): void
    {
        $this->shopwareCred(null, 'Andere');
        $cred = $this->shopwareCred();

        $this->actingAs($this->user)->put("/credentials/{$cred->id}", [
            'label' => 'Andere',
            'credentials' => ['shop_url' => 'https://shop.test', 'client_id' => 'SWIAOLD', 'client_secret' => ''],
        ])->assertSessionHasErrors('label');
        $this->assertSame('Hofversand', $cred->fresh()->label);
    }

    public function test_update_may_take_label_of_deleted_credential(): void
    {
        $this->shopwareCred(null, 'Alt')->delete();
        $cred = $this->shopwareCred();

        $this->actingAs($this->user)->put("/credentials/{$cred->id}", [
            'label' => 'Alt',
            'credentials' => ['shop_url' => 'https://shop.test', 'client_id' => 'SWIAOLD', 'client_secret' => ''],
        ])->assertSessionHasNoErrors();
        $this->assertSame('Alt', $cred->fresh()->label);
    }

    public function test_other_users_cannot_edit_update_test_or_delete(): void
    {
        $cred = $this->shopwareCred();
        $other = $this->makeUser();

        $this->actingAs($other)->get("/credentials/{$cred->id}/edit")->assertNotFound();
        $this->actingAs($other)->put("/credentials/{$cred->id}", [
            'label' => 'x', 'credentials' => ['shop_url' => 'https://evil.test', 'client_id' => 'x'],
        ])->assertNotFound();
        $this->actingAs($other)->post("/credentials/{$cred->id}/test")->assertNotFound();
        $this->actingAs($other)->delete("/credentials/{$cred->id}")->assertNotFound();

        $this->assertNotNull($cred->fresh());
        $this->assertSame('https://shop.test', $cred->fresh()->getCredential('shop_url'));
    }

    public function test_index_shows_edit_link(): void
    {
        $cred = $this->shopwareCred();
        $this->actingAs($this->user)->get('/credentials')
            ->assertOk()
            ->assertSee(route('credentials.edit', $cred), false);
    }
}
