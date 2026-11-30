<?php

namespace App\Services;

use App\Models\Firm;
use App\Models\ReferralReward;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\ReferralRewardNotification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Programa de referidos.
 *
 * - Cada firma tiene un enlace legalweb.com.co/?ref=CODIGO.
 * - La firma que se registra con ese enlace obtiene 10 % de descuento en su primer pago.
 * - Cuando ese primer pago se aprueba, la firma que invito gana 1 mes gratis: se suma a su
 *   plan de pago vigente o, si aun no paga, queda guardado y se suma a su proximo pago.
 * - Maximo 12 meses ganados por firma en 12 meses.
 */
class ReferralProgram
{
    public const DISCOUNT_PERCENT = 10;

    public const REWARD_MONTHS = 1;

    public const MAX_MONTHS_PER_YEAR = 12;

    public const COOKIE = 'lw_ref';

    public const CODE_PATTERN = '/^[A-Z0-9]{6,12}$/';

    public function firmFromCode(?string $code): ?Firm
    {
        $code = strtoupper(trim((string) $code));

        if (! preg_match(self::CODE_PATTERN, $code)) {
            return null;
        }

        return Firm::where('referral_code', $code)->first();
    }

    /**
     * Asocia la firma recien creada con la firma que la invito (solo una vez).
     */
    public function attachReferrer(Firm $newFirm, ?string $code): void
    {
        $referrer = $this->firmFromCode($code);

        if (! $referrer || $referrer->is($newFirm) || $newFirm->referred_by_firm_id) {
            return;
        }

        $newFirm->forceFill(['referred_by_firm_id' => $referrer->id])->save();
    }

    /**
     * Si la firma ya tuvo algun pago aprobado (fuera de la suscripcion indicada).
     */
    public function hasPaidBefore(Firm $firm, ?int $exceptSubscriptionId = null): bool
    {
        return Subscription::where('firm_id', $firm->id)
            ->whereNotNull('wompi_reference')
            ->whereIn('status', ['active', 'expired'])
            ->when($exceptSubscriptionId, fn ($query, $id) => $query->where('id', '!=', $id))
            ->exists();
    }

    public function isEligibleForDiscount(Firm $firm): bool
    {
        return $firm->referred_by_firm_id !== null && ! $this->hasPaidBefore($firm);
    }

    /**
     * Descuento por invitacion (en pesos) para el primer pago; 0 si no aplica.
     */
    public function discountFor(Firm $firm, int $amount): int
    {
        return $this->isEligibleForDiscount($firm) ? (int) round($amount * self::DISCOUNT_PERCENT / 100) : 0;
    }

    /**
     * Se llama cada vez que se aprueba un pago. Nunca lanza excepciones: un fallo del
     * programa de referidos no debe impedir que se active el plan pagado.
     */
    public function onPaymentApproved(Subscription $subscription): void
    {
        try {
            $subscription->loadMissing('firm');
            $firm = $subscription->firm;

            if (! $firm) {
                return;
            }

            $this->applyBankedCredit($firm, $subscription);
            $this->rewardReferrer($firm, $subscription);
        } catch (\Throwable $e) {
            Log::warning('Referidos: no se pudo procesar el pago '.$subscription->id.': '.$e->getMessage());
        }
    }

    /**
     * Suma al pago recien aprobado los meses que la firma tenia guardados.
     */
    private function applyBankedCredit(Firm $firm, Subscription $subscription): void
    {
        $firm->refresh();
        $months = (int) $firm->referral_credit_months;

        if ($months < 1 || ! $subscription->ends_at) {
            return;
        }

        DB::transaction(function () use ($firm, $subscription, $months): void {
            $subscription->update(['ends_at' => $subscription->ends_at->copy()->addMonths($months)]);
            $firm->forceFill(['referral_credit_months' => 0])->save();

            ReferralReward::where('referrer_firm_id', $firm->id)
                ->where('status', ReferralReward::STATUS_BANKED)
                ->update(['status' => ReferralReward::STATUS_APPLIED, 'subscription_id' => $subscription->id, 'applied_at' => now()]);
        });
    }

    private function rewardReferrer(Firm $referred, Subscription $subscription): void
    {
        if (! $referred->referred_by_firm_id || $this->hasPaidBefore($referred, $subscription->id)) {
            return;
        }

        $referrer = Firm::find($referred->referred_by_firm_id);

        if (! $referrer || ReferralReward::where('referred_firm_id', $referred->id)->exists()) {
            return;
        }

        $monthsThisYear = (int) ReferralReward::where('referrer_firm_id', $referrer->id)
            ->where('created_at', '>=', now()->subYear())
            ->sum('months');

        if ($monthsThisYear + self::REWARD_MONTHS > self::MAX_MONTHS_PER_YEAR) {
            Log::info('Referidos: la firma ya gano el maximo de meses del ano', ['referrer' => $referrer->id, 'referred' => $referred->id]);

            return;
        }

        $current = $this->activePaidSubscription($referrer);
        $newEndsAt = null;

        try {
            $reward = DB::transaction(function () use ($referrer, $referred, $current, &$newEndsAt): ReferralReward {
                if ($current) {
                    $newEndsAt = $current->ends_at->copy()->addMonths(self::REWARD_MONTHS);
                    $current->update(['ends_at' => $newEndsAt]);
                } else {
                    $referrer->increment('referral_credit_months', self::REWARD_MONTHS);
                }

                return ReferralReward::create([
                    'referrer_firm_id' => $referrer->id,
                    'referred_firm_id' => $referred->id,
                    'subscription_id' => $current?->id,
                    'months' => self::REWARD_MONTHS,
                    'status' => $current ? ReferralReward::STATUS_APPLIED : ReferralReward::STATUS_BANKED,
                    'applied_at' => $current ? now() : null,
                ]);
            });
        } catch (QueryException $e) {
            // Otro proceso ya registro el premio de esta firma invitada (indice unico).
            return;
        }

        $this->notifyReferrer($referrer, $referred, $reward, $newEndsAt);

        app(N8nWebhook::class)->dispatch('referral.rewarded', [
            'referrer' => N8nWebhook::firmData($referrer),
            'referred' => N8nWebhook::firmData($referred),
            'months' => $reward->months,
            'status' => $reward->status,
            'new_ends_at' => $newEndsAt?->toDateString(),
        ], $referrer->id);
    }

    private function activePaidSubscription(Firm $firm): ?Subscription
    {
        return Subscription::where('firm_id', $firm->id)
            ->where('status', 'active')
            ->whereNotNull('wompi_reference')
            ->whereNotNull('ends_at')
            ->where('ends_at', '>', now())
            ->latest('ends_at')
            ->first();
    }

    private function notifyReferrer(Firm $referrer, Firm $referred, ReferralReward $reward, ?Carbon $newEndsAt): void
    {
        $admins = User::where('firm_id', $referrer->id)->whereIn('role', ['admin', 'superadmin'])->get();

        foreach ($admins as $admin) {
            try {
                $admin->notify(new ReferralRewardNotification($referred->name, $reward->status, $newEndsAt));
            } catch (\Throwable $e) {
                Log::warning('Referidos: no se pudo avisar el premio: '.$e->getMessage(), ['user_id' => $admin->id]);
            }
        }
    }

    /**
     * Resumen para la pagina "Invitar colegas".
     *
     * @return array{registered: int, paid: int, months_earned: int, months_banked: int}
     */
    public function statsFor(Firm $firm): array
    {
        return [
            'registered' => $firm->referredFirms()->count(),
            'paid' => $firm->referralRewards()->count(),
            'months_earned' => (int) $firm->referralRewards()->sum('months'),
            'months_banked' => (int) $firm->referral_credit_months,
        ];
    }
}
