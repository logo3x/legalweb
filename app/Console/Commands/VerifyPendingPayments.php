<?php

namespace App\Console\Commands;

use App\Models\PaymentTest;
use App\Models\Subscription;
use App\Services\SubscriptionActivator;
use App\Services\WompiCheckout;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature('app:verify-pending-payments')]
#[Description('Verifica transacciones pendientes consultando directo a Wompi (por si el webhook no llega)')]
class VerifyPendingPayments extends Command
{
    public function handle(): void
    {
        $origin = strtoupper(config('services.wompi.origin', 'legalweb')).'-';

        $pendings = Subscription::where('status', 'pending')
            ->whereNotNull('wompi_reference')
            ->where('wompi_reference', 'like', "{$origin}%")
            ->where('created_at', '>=', now()->subDays(7))
            ->get();

        $this->info("Verificando {$pendings->count()} suscripciones pendientes");

        $verified = 0;

        foreach ($pendings as $sub) {
            try {
                // La busqueda por referencia exige la llave privada de Wompi.
                $tx = app(WompiCheckout::class)->fetchByReference($sub->wompi_reference);

                if (! $tx) {
                    continue;
                }

                $status = $tx['status'] ?? 'PENDING';

                if ($status === 'APPROVED') {
                    if (app(SubscriptionActivator::class)->activate($sub, $tx)) {
                        $this->info("Activada: {$sub->wompi_reference}");
                        $verified++;
                    } else {
                        $this->warn("No activada (monto o datos no coinciden): {$sub->wompi_reference}");
                    }
                } elseif (in_array($status, ['DECLINED', 'ERROR', 'VOIDED'])) {
                    $sub->update(['status' => 'canceled']);
                    $this->warn("Cancelada: {$sub->wompi_reference}");
                }
            } catch (\Exception $e) {
                Log::warning('Error verificando pago: '.$e->getMessage(), ['reference' => $sub->wompi_reference]);
            }
        }

        $this->info("Total verificadas: {$verified}");

        // Pagos de prueba de la pasarela (Super Admin): solo se actualiza su estado.
        PaymentTest::where('status', 'pending')
            ->where('created_at', '>=', now()->subDays(2))
            ->get()
            ->each(function (PaymentTest $test): void {
                $tx = app(WompiCheckout::class)->fetchByReference($test->reference);

                if ($tx) {
                    $test->applyTransaction($tx);
                }
            });
    }
}
