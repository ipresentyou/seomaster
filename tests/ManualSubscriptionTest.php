<?php

use App\Http\Middleware\EnsureSubscriptionIsActive;
use App\Jobs\ExpireManualSubscriptionsJob;
use App\Jobs\SendRenewalReminderJob;
use App\Mail\RenewalReminderMail;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\PayPalService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

class ManualSubscriptionTest extends TestCase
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
        Carbon::setTestNow('2027-01-15 12:00:00');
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
            '2026_12_28_000001_add_payment_suspension_to_subscriptions.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
        $this->app->instance(PayPalService::class, Mockery::mock(PayPalService::class));
        Mail::fake();
        Route::get('/test-subscription-gate', fn () => 'allowed')
            ->middleware(['web', 'auth', EnsureSubscriptionIsActive::class]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function sub(?string $end, ?string $paypalId = null): Subscription
    {
        $user = User::forceCreate([
            'name' => 'Manual Tester', 'email' => uniqid() . '@example.test', 'password' => 'unused',
            'status' => 'active', 'email_verified_at' => now(), 'onboarding_completed_at' => now(),
        ]);
        $plan = SubscriptionPlan::firstOrCreate(['slug' => 'agency'], ['name' => 'Agency', 'price_monthly' => 149]);
        return Subscription::create([
            'user_id' => $user->id, 'subscription_plan_id' => $plan->id, 'status' => 'active',
            'billing_cycle' => 'monthly', 'paypal_subscription_id' => $paypalId,
            'current_period_start' => now()->subMonth(),
            'current_period_end' => $end === null ? null : now()->modify($end),
        ]);
    }

    public function test_manual_subscription_is_active_until_period_end(): void
    {
        $sub = $this->sub('+1 hour');
        $this->assertTrue($sub->isActive());
        $this->actingAs($sub->user)->get('/test-subscription-gate')->assertOk();

        $this->travel(2)->hours();
        $this->assertFalse($sub->fresh()->isActive());
        $this->assertNull($sub->user->fresh()->activeSubscription);
        $this->actingAs($sub->user)->get('/test-subscription-gate')->assertRedirect(route('subscription.index'));
    }

    public function test_manual_subscription_without_period_end_stays_active(): void
    {
        $sub = $this->sub(null);
        $this->assertTrue($sub->isActive());
        $this->assertNotNull($sub->user->activeSubscription);
    }

    public function test_paypal_subscription_is_not_cut_off_by_period_end(): void
    {
        // Verlängerung kommt per Webhook; ein verspäteter Webhook darf den Zugang nicht sperren.
        $sub = $this->sub('-1 hour', 'I-PAYPAL123');
        $this->assertTrue($sub->isActive());
        $this->assertNotNull($sub->user->activeSubscription);
    }

    public function test_job_cancels_expired_manual_subscriptions_and_notifies_admin(): void
    {
        $expired = $this->sub('-1 minute');
        $running = $this->sub('+10 days');
        $paypal  = $this->sub('-1 minute', 'I-PAYPAL123');

        (new ExpireManualSubscriptionsJob(3))->handle();

        $this->assertSame('cancelled', $expired->fresh()->status);
        $this->assertNotNull($expired->fresh()->cancelled_at);
        $this->assertSame('active', $running->fresh()->status);
        $this->assertSame('active', $paypal->fresh()->status);
        $this->assertFalse($expired->user->fresh()->hasActiveSubscription());
    }

    public function test_job_is_idempotent(): void
    {
        $expired = $this->sub('-1 minute');
        (new ExpireManualSubscriptionsJob(3))->handle();
        $cancelledAt = $expired->fresh()->cancelled_at;
        $this->travel(1)->days();
        (new ExpireManualSubscriptionsJob(3))->handle();
        $this->assertEquals($cancelledAt, $expired->fresh()->cancelled_at);
    }

    public function test_renewal_reminder_skips_manual_subscriptions(): void
    {
        $manual = $this->sub('+3 days');
        $paypal = $this->sub('+3 days', 'I-PAYPAL123');

        (new SendRenewalReminderJob(3))->handle();

        Mail::assertSent(RenewalReminderMail::class, fn ($m) => $m->hasTo($paypal->user->email));
        Mail::assertNotSent(RenewalReminderMail::class, fn ($m) => $m->hasTo($manual->user->email));
    }

    public function test_payment_suspension_blocks_tools_and_shows_notice(): void
    {
        $sub = $this->sub('+10 days');
        $sub->update([
            'status' => 'suspended', 'suspended_at' => now(),
            'suspension_reason' => 'Rechnung RE261065 ist noch offen.',
        ]);
        $user = $sub->user->fresh();

        $this->assertFalse($user->hasActiveSubscription());
        $this->assertTrue($user->paymentSuspendedSubscription()->is($sub));
        $this->actingAs($user)->get('/test-subscription-gate')
            ->assertRedirect(route('subscription.index'))
            ->assertSessionHas('warning', fn ($m) => str_contains($m, 'offenen Rechnung'));

        $page = $this->actingAs($user)->get(route('subscription.index'))->assertOk();
        $page->assertSee('payment-suspension-modal', false);
        $page->assertSee('Rechnung RE261065 ist noch offen.');
        $page->assertSee('Bitte schließe dafür kein neues Abo ab.');
    }

    public function test_unsuspending_restores_access_and_hides_notice(): void
    {
        $sub = $this->sub('+10 days');
        $sub->update(['status' => 'suspended', 'suspended_at' => now(), 'suspension_reason' => 'offen']);
        $sub->update(['status' => 'active', 'suspended_at' => null, 'suspension_reason' => null]);
        $user = $sub->user->fresh();

        $this->assertTrue($user->hasActiveSubscription());
        $this->assertNull($user->paymentSuspendedSubscription());
        $this->actingAs($user)->get('/test-subscription-gate')->assertOk();
        $this->actingAs($user)->get(route('subscription.index'))->assertOk()
            ->assertDontSee('payment-suspension-modal', false);
    }

    public function test_paypal_suspension_does_not_show_payment_notice(): void
    {
        $sub = $this->sub('+10 days', 'I-PAYPAL123');
        $sub->update(['status' => 'suspended', 'paypal_status' => 'SUSPENDED']);

        $this->assertNull($sub->user->fresh()->paymentSuspendedSubscription());
    }
}
