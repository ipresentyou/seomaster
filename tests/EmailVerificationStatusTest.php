<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;

class EmailVerificationStatusTest extends TestCase
{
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
            '2024_01_01_000005_add_onboarding_to_users_table.php',
            '2026_02_25_210346_create_permission_tables.php',
            '2026_05_29_000002_add_billing_fields_to_users_table.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
    }

    private function user(bool $verified): User
    {
        return User::forceCreate([
            'name' => 'Verify Tester', 'email' => uniqid() . '@example.test', 'password' => 'unused',
            'status' => 'active', 'email_verified_at' => $verified ? now() : null,
        ]);
    }

    public function test_status_is_false_until_verified(): void
    {
        $user = $this->user(false);

        $this->actingAs($user)->getJson(route('verification.status'))
            ->assertOk()->assertExactJson(['verified' => false, 'redirect' => null]);
    }

    public function test_status_reports_verification_from_other_browser(): void
    {
        $user = $this->user(false);
        $this->actingAs($user);

        // Link wurde woanders geklickt: nur die Datenbank ändert sich.
        User::whereKey($user->id)->update(['email_verified_at' => now()]);
        $user->refresh();

        $this->getJson(route('verification.status'))
            ->assertOk()
            ->assertJson(['verified' => true, 'redirect' => route('dashboard') . '?verified=1']);
    }

    public function test_status_requires_login(): void
    {
        $this->getJson(route('verification.status'))->assertUnauthorized();
    }

    public function test_notice_page_contains_polling(): void
    {
        $this->actingAs($this->user(false))->get(route('verification.notice'))
            ->assertOk()
            ->assertSee(json_encode(route('verification.status')), false)
            ->assertSee('geht automatisch weiter');
    }
}
