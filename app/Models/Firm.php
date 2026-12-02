<?php

namespace App\Models;

use App\Services\FirmPlan;
use Database\Factories\FirmFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'name',
    'nit',
    'legal_name',
    'email',
    'phone',
    'address',
    'city',
    'department',
    'logo_path',
    'website',
    'description',
    'bank_name',
    'bank_account_type',
    'bank_account_number',
    'bank_account_holder',
    'billing_notes',
    'onboarding_completed',
    'tracking_status',
    'tracking_tags',
    'tracking_notes',
    'last_admin_review_at',
])]
class Firm extends Model
{
    /** @use HasFactory<FirmFactory> */
    use HasFactory;

    public const TRACKING_STATUSES = [
        'prospecto' => 'Prospecto',
        'activo' => 'Activo',
        'pausado' => 'Pausado',
        'perdido' => 'Perdido',
        'no_contactar' => 'No contactar',
    ];

    protected function casts(): array
    {
        return [
            'onboarding_completed' => 'boolean',
            'tracking_tags' => 'array',
            'last_admin_review_at' => 'datetime',
            'plan_limits_notice_at' => 'datetime',
            'monitoring_swapped_at' => 'datetime',
            'auto_renew_authorized_at' => 'datetime',
            'auto_renew_failures' => 'integer',
            'plan_limits_final_notice_at' => 'datetime',
            'referral_credit_months' => 'integer',
        ];
    }

    /**
     * Codigo para invitar colegas (se crea la primera vez que se pide). Sin letras que se
     * confunden (0/O, 1/I/L) porque a veces se dicta por telefono.
     */
    public function referralCode(): string
    {
        if ($this->referral_code) {
            return $this->referral_code;
        }

        do {
            $code = collect(range(1, 8))->map(fn (): string => 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'[random_int(0, 30)])->implode('');
        } while (self::where('referral_code', $code)->exists());

        $this->forceFill(['referral_code' => $code])->save();

        return $code;
    }

    public function referralUrl(): string
    {
        return url('/').'/?ref='.$this->referralCode();
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'referred_by_firm_id');
    }

    public function referredFirms(): HasMany
    {
        return $this->hasMany(self::class, 'referred_by_firm_id');
    }

    public function referralRewards(): HasMany
    {
        return $this->hasMany(ReferralReward::class, 'referrer_firm_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function legalCases(): HasMany
    {
        return $this->hasMany(LegalCase::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->where('status', 'active')->latestOfMany();
    }

    public function getLogoUrlAttribute(): string
    {
        if ($this->logo_path) {
            return Storage::url($this->logo_path);
        }

        return '/images/default-firm-logo.svg';
    }

    /**
     * Datos de marca listos para inyectar en correos via MailMessage::with().
     * Solo devuelve firmLogo cuando la firma tiene un PNG/JPG cargado (los
     * clientes de correo no renderizan SVG de forma confiable).
     *
     * @return array{firmLogo: ?string, firmName: ?string}
     */
    public function emailBrand(): array
    {
        $logoUrl = null;

        if ($this->logo_path) {
            $extension = strtolower(pathinfo($this->logo_path, PATHINFO_EXTENSION));
            $emailFriendly = in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'gif']);

            if ($emailFriendly) {
                $logoUrl = url(Storage::url($this->logo_path));
            }
        }

        return [
            'firmLogo' => $logoUrl,
            'firmName' => $this->name,
        ];
    }

    /**
     * Modo solo lectura: suscripcion en mora o vencida con el periodo de gracia terminado.
     */
    public function isReadOnly(): bool
    {
        $subscription = Subscription::where('firm_id', $this->id)
            ->whereIn('status', ['active', 'past_due'])
            ->latest('id')
            ->first();

        if (! $subscription) {
            return false;
        }

        return $subscription->status === 'past_due'
            || ($subscription->grace_until && $subscription->grace_until->isPast() && $subscription->ends_at && $subscription->ends_at->isPast());
    }

    public function realCasesCount(): int
    {
        return $this->legalCases()->where('is_demo', false)->count();
    }

    public function realClientsCount(): int
    {
        return $this->clients()->where('is_demo', false)->count();
    }

    /**
     * Limites y funciones que permite el plan vigente de la firma.
     */
    public function planLimits(): FirmPlan
    {
        return new FirmPlan($this);
    }

    public function canCreateCase(): bool
    {
        return $this->planLimits()->canAddActiveCase();
    }

    public function casesRemaining(): int|string
    {
        $limits = $this->planLimits();
        $max = $limits->maxActiveCases();

        return $max === null ? 'Ilimitados' : max(0, $max - $limits->activeCasesCount());
    }

    /**
     * La firma registro una tarjeta y autorizo el cobro automatico de la renovacion.
     */
    public function hasAutoRenewCard(): bool
    {
        return filled($this->wompi_payment_source_id) && $this->auto_renew_authorized_at !== null;
    }
}
