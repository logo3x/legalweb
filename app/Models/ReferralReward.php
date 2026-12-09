<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mes gratis ganado por una firma cuando una firma que invito hizo su primer pago.
 */
#[Fillable([
    'referrer_firm_id',
    'referred_firm_id',
    'subscription_id',
    'months',
    'status',
    'applied_at',
])]
class ReferralReward extends Model
{
    public const STATUS_APPLIED = 'applied';

    public const STATUS_BANKED = 'banked';

    protected function casts(): array
    {
        return [
            'months' => 'integer',
            'applied_at' => 'datetime',
        ];
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Firm::class, 'referrer_firm_id');
    }

    public function referred(): BelongsTo
    {
        return $this->belongsTo(Firm::class, 'referred_firm_id');
    }
}
