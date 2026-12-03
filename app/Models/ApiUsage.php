<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiUsage extends Model
{
    protected $table = 'api_usages';
    
    protected $fillable = [
        'user_id',
        'service',
        'feature',
        'usage_date',
        'calls_count',
    ];

    protected $casts = [
        'usage_date' => 'date',
        'calls_count' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Track API usage and check daily limit
     */
    public static function trackAndCheckLimit(int $userId, string $service, string $feature, int $dailyLimit = 10): bool
    {
        $today = now()->toDateString();
        
        $usage = static::firstOrCreate(
            [
                'user_id' => $userId,
                'service' => $service,
                'feature' => $feature,
                'usage_date' => $today,
            ],
            [
                'calls_count' => 0,
            ]
        );

        // Check if limit exceeded
        if ($usage->calls_count >= $dailyLimit) {
            return false; // Limit reached
        }

        // Increment usage
        $usage->increment('calls_count');
        return true; // Allowed
    }

    /** Service-Kennung für die allgemeine Zählung aller KI-Anfragen. */
    public const SERVICE_AI = 'ai_call';

    /** Labels der gezählten Funktionen für die Anzeige. */
    public const FEATURE_LABELS = [
        'meta'     => 'Meta-Daten',
        'alt_text' => 'Alt-Texte',
        'seo_text' => 'SEO-Texte',
    ];

    /**
     * Zählt eine erfolgreiche KI-Anfrage (ohne Limitprüfung).
     */
    public static function recordCall(int $userId, string $feature): void
    {
        $usage = static::firstOrCreate([
            'user_id'    => $userId,
            'service'    => self::SERVICE_AI,
            'feature'    => $feature,
            'usage_date' => now()->toDateString(),
        ], ['calls_count' => 0]);

        $usage->increment('calls_count');
    }

    /** Alle KI-Calls des Nutzers am heutigen Tag. */
    public static function todayCalls(int $userId): int
    {
        return (int) static::where('user_id', $userId)
            ->where('service', self::SERVICE_AI)
            ->where('usage_date', now()->toDateString())
            ->sum('calls_count');
    }

    /**
     * Tageskontingent laut Tarif; null = unbegrenzt (Admins, Tarif ohne Wert).
     */
    public static function dailyLimitFor(?User $user): ?int
    {
        if (! $user || $user->hasRole('admin')) return null;

        $limit = (int) ($user->activeSubscription?->plan?->max_api_calls_per_day ?? 0);

        return $limit > 0 ? $limit : null;
    }

    /**
     * KI-Calls je Tag der letzten $days Tage (inkl. heute), älteste zuerst.
     *
     * @return array<string, int>  'Y-m-d' => Anzahl
     */
    public static function dailyCalls(int $userId, int $days = 14): array
    {
        $from = now()->subDays($days - 1)->startOfDay();

        $counts = static::where('user_id', $userId)
            ->where('service', self::SERVICE_AI)
            ->where('usage_date', '>=', $from->toDateString())
            ->selectRaw('usage_date, SUM(calls_count) as total')
            ->groupBy('usage_date')
            ->pluck('total', 'usage_date')
            ->mapWithKeys(fn ($v, $k) => [substr((string) $k, 0, 10) => (int) $v]);

        $result = [];
        for ($d = $from->copy(); $d->lte(now()); $d->addDay()) {
            $result[$d->toDateString()] = $counts[$d->toDateString()] ?? 0;
        }

        return $result;
    }

    /**
     * KI-Calls je Funktion seit $since.
     *
     * @return array<string, int>
     */
    public static function callsByFeature(int $userId, \DateTimeInterface $since): array
    {
        return static::where('user_id', $userId)
            ->where('service', self::SERVICE_AI)
            ->where('usage_date', '>=', $since->format('Y-m-d'))
            ->selectRaw('feature, SUM(calls_count) as total')
            ->groupBy('feature')
            ->pluck('total', 'feature')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /**
     * Get today's usage for user
     */
    public static function getTodayUsage(int $userId, string $service): int
    {
        return static::where('user_id', $userId)
            ->where('service', $service)
            ->where('usage_date', now()->toDateString())
            ->sum('calls_count');
    }
}
