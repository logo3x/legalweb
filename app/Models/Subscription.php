<?php

namespace App\Models;

use App\Services\CaseMonitoring;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'firm_id',
    'plan_id',
    'billing_cycle',
    'amount_in_cents',
    'discount_code_id',
    'original_amount',
    'discount_amount',
    'is_referral_discount',
    'status',
    'is_auto_renewal',
    'starts_at',
    'ends_at',
    'trial_ends_at',
    'wompi_reference',
    'wompi_subscription_id',
    'wompi_metadata',
])]
class Subscription extends Model
{
    protected function casts(): array
    {
        return [
            'amount_in_cents' => 'integer',
            'is_auto_renewal' => 'boolean',
            'is_referral_discount' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'wompi_metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Al cambiar de plan (o vencer) se reajustan los procesos vigilados y los usuarios activos.
        static::saved(function (Subscription $subscription): void {
            if ($subscription->firm_id && ($firm = Firm::find($subscription->firm_id))) {
                CaseMonitoring::for($firm)->rebalance();
            }
        });
    }

    public function firm(): BelongsTo
    {
        return $this->belongsTo(Firm::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function discountCode(): BelongsTo
    {
        return $this->belongsTo(DiscountCode::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && (! $this->ends_at || $this->ends_at->isFuture());
    }

    public function isOnTrial(): bool
    {
        return $this->trial_ends_at && $this->trial_ends_at->isFuture();
    }
}
