<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Runs daily. Manuell freigeschaltete Abos (Zahlung per Rechnung, ohne PayPal):
 *  - erinnert den Admin $remindDaysAhead Tage vor Laufzeitende (Rechnung/Verlängerung),
 *  - beendet abgelaufene Abos (status cancelled) und informiert den Admin.
 *
 * Der Zugang endet unabhängig davon schon über Subscription::isActive() bzw.
 * User::activeSubscription(); der Job gleicht nur den Status ab.
 */
class ExpireManualSubscriptionsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const ADMIN_EMAIL = 'mail@kreativ.team';

    public int $tries   = 3;
    public int $timeout = 120;

    public function __construct(
        private readonly int $remindDaysAhead = 3
    ) {}

    public function handle(): void
    {
        $manualActive = fn () => Subscription::query()
            ->with('user', 'plan')
            ->where('status', 'active')
            ->whereNull('paypal_subscription_id')
            ->whereNotNull('current_period_end');

        $expired = $manualActive()->where('current_period_end', '<=', now())->get();
        foreach ($expired as $subscription) {
            $subscription->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            Log::info("[ManualSubscriptions] Abo #{$subscription->id} ({$subscription->user?->email}) abgelaufen und beendet.");
        }

        $dueSoon = $manualActive()
            ->whereDate('current_period_end', now()->addDays($this->remindDaysAhead)->toDateString())
            ->get();

        if ($expired->isNotEmpty()) {
            $this->notifyAdmin(
                'Manuelle Abos abgelaufen',
                "Folgende manuell freigeschaltete Abos sind abgelaufen und wurden beendet. Der Zugang ist gesperrt, bis das Abo im Admin verlängert wird:",
                $expired
            );
        }
        if ($dueSoon->isNotEmpty()) {
            $this->notifyAdmin(
                "Manuelle Abos laufen in {$this->remindDaysAhead} Tagen ab",
                "Folgende manuell freigeschaltete Abos laufen bald ab. Bei Verlängerung bitte Rechnung stellen und das Laufzeitende im Admin anpassen:",
                $dueSoon
            );
        }
    }

    /** @param Collection<int, Subscription> $subscriptions */
    private function notifyAdmin(string $subject, string $intro, Collection $subscriptions): void
    {
        $lines = $subscriptions->map(fn (Subscription $s) => sprintf(
            '- #%d %s (%s), Tarif %s, Laufzeitende %s',
            $s->id,
            $s->user?->name ?? '?',
            $s->user?->email ?? '?',
            $s->plan?->name ?? '?',
            $s->current_period_end?->format('d.m.Y H:i') ?? '-'
        ))->implode("\n");

        Mail::raw("{$intro}\n\n{$lines}\n\nAdmin: " . url('/admin/subscriptions'), function ($message) use ($subject) {
            $message->to(self::ADMIN_EMAIL)->subject("SEOmaster: {$subject}");
        });
    }
}
