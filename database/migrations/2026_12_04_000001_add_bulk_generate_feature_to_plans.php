<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Batch-Optimierung ("Alle optimieren"/"Alle speichern") laut Preisseite erst ab
 * Professional: Feature bulk_generate für pro und agency ergänzen.
 */
return new class extends Migration
{
    private const PLANS = ['pro', 'agency'];

    public function up(): void
    {
        $this->each(function (array $features) {
            return in_array('bulk_generate', $features, true) ? $features : [...$features, 'bulk_generate'];
        });
    }

    public function down(): void
    {
        $this->each(fn (array $features) => array_values(array_diff($features, ['bulk_generate'])));
    }

    private function each(\Closure $map): void
    {
        foreach (DB::table('subscription_plans')->whereIn('slug', self::PLANS)->get(['id', 'features']) as $plan) {
            $features = json_decode($plan->features ?? '[]', true) ?: [];
            DB::table('subscription_plans')->where('id', $plan->id)
                ->update(['features' => json_encode($map($features))]);
        }
    }
};
