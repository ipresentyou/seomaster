<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    protected $table = 'subscriptions';
    
    protected $fillable = [
        'user_id', 'subscription_plan_id',
        'status', 'billing_cycle',
        'trial_ends_at', 'current_period_start', 'current_period_end',
        'cancelled_at', 'paypal_subscription_id', 'paypal_order_id', 'paypal_status',
        'amount', 'currency',
        'trial_feedback_sent_at',
        'suspended_at', 'suspension_reason',
    ];

    protected $casts = [
        'trial_ends_at'         => 'datetime',
        'current_period_start'  => 'datetime',
        'current_period_end'    => 'datetime',
        'cancelled_at'          => 'datetime',
        'amount'                => 'float',
        'trial_feedback_sent_at' => 'datetime',
        'suspended_at'          => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }
    public function invoices()
    {
        return $this->hasMany(SubscriptionInvoice::class);
    }

    public function isActive(): bool
    {
        return ($this->status === 'active' && ! $this->isManualExpired())
            || $this->isOnTrial()
            || $this->isCancelledButRunning();
    }

    /**
     * Manuell freigeschaltet (z. B. Zahlung per Rechnung) statt über PayPal.
     */
    public function isManual(): bool
    {
        return ! $this->paypal_subscription_id;
    }

    /**
     * Manuelles Abo, dessen Laufzeit abgelaufen ist. Ohne Laufzeitende gilt es unbegrenzt.
     */
    public function isManualExpired(): bool
    {
        return $this->status === 'active'
            && $this->isManual()
            && $this->current_period_end !== null
            && ! $this->current_period_end->isFuture();
    }

    /**
     * Testphase läuft noch – auch wenn sie bereits gekündigt wurde.
     */
    public function isOnTrial(): bool
    {
        $trialRow = $this->status === 'trial'
            || ($this->status === 'cancelled' && ! $this->paypal_subscription_id);

        return $trialRow && (bool) $this->trial_ends_at?->isFuture();
    }

    /**
     * Gekündigt, aber die Laufzeit (Testphase bzw. bezahlte Periode) ist noch nicht vorbei.
     */
    public function isCancelledButRunning(): bool
    {
        return $this->status === 'cancelled' && (bool) $this->accessEndsAt()?->isFuture();
    }

    /**
     * Bis wann der Zugang nach einer Kündigung bestehen bleibt.
     */
    public function accessEndsAt(): ?\Illuminate\Support\Carbon
    {
        return $this->paypal_subscription_id ? $this->current_period_end : $this->trial_ends_at;
    }

    /**
     * Vom Admin wegen offener Zahlung gesperrt (nicht durch PayPal).
     */
    public function isPaymentSuspended(): bool
    {
        return $this->status === 'suspended' && $this->suspended_at !== null;
    }

    public function isTrial(): bool
    {
        return $this->status === 'trial';
    }
}
