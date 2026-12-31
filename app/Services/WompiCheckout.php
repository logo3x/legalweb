<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Web Checkout de Wompi y consulta de transacciones. Lo usan el pago de planes (WompiController)
 * y la prueba de pasarela del superadmin.
 */
class WompiCheckout
{
    public const CURRENCY = 'COP';

    /**
     * Monto minimo que Wompi acepta por transaccion (en pesos).
     */
    public const MIN_AMOUNT = 1500;

    /**
     * Prefijo de las referencias de esta app (la cuenta Wompi se comparte con otras apps).
     */
    public function originPrefix(): string
    {
        return strtoupper((string) config('services.wompi.origin', 'legalweb')).'-';
    }

    /**
     * Prefijo de las referencias de los pagos de prueba de la pasarela.
     */
    public function testPrefix(): string
    {
        return $this->originPrefix().'TEST-';
    }

    public function isTestReference(string $reference): bool
    {
        return str_starts_with($reference, $this->testPrefix());
    }

    /**
     * 'prod', 'test' o 'sin configurar', segun la llave publica.
     */
    public function environment(): string
    {
        $key = (string) config('services.wompi.public_key');

        return match (true) {
            str_starts_with($key, 'pub_prod_') => 'prod',
            str_starts_with($key, 'pub_test_') => 'test',
            default => 'sin configurar',
        };
    }

    /**
     * URL del Web Checkout de Wompi con la firma de integridad. La misma URL sirve para
     * pruebas y produccion: el ambiente lo define la llave publica.
     */
    public function checkoutUrl(string $reference, int $amountInCents, string $redirectUrl): string
    {
        $signature = hash('sha256', $reference.$amountInCents.self::CURRENCY.config('services.wompi.integrity_secret'));

        return 'https://checkout.wompi.co/p/?'.http_build_query([
            'public-key' => config('services.wompi.public_key'),
            'currency' => self::CURRENCY,
            'amount-in-cents' => $amountInCents,
            'reference' => $reference,
            'redirect-url' => $redirectUrl,
            'signature:integrity' => $signature,
        ]);
    }

    /**
     * Consulta la transaccion directamente en la API de Wompi: es la unica fuente confiable
     * de referencia, monto y estado (los datos del navegador o del evento pueden alterarse).
     *
     * @return array<string, mixed>|null
     */
    public function fetchTransaction(string $transactionId): ?array
    {
        if (! preg_match('/^[A-Za-z0-9\-]{1,80}$/', $transactionId)) {
            return null;
        }

        try {
            $response = Http::timeout(15)->get(config('services.wompi.base_url').'/transactions/'.$transactionId);
        } catch (\Throwable $e) {
            Log::warning('Wompi: no se pudo consultar la transaccion', ['id' => $transactionId, 'error' => $e->getMessage()]);

            return null;
        }

        $transaction = $response->successful() ? $response->json('data') : null;

        return is_array($transaction) && ($transaction['id'] ?? null) === $transactionId ? $transaction : null;
    }

    /**
     * Ultima transaccion de una referencia (para verificar cuando no llego el regreso ni el evento).
     * Requiere la llave privada.
     *
     * @return array<string, mixed>|null
     */
    public function fetchByReference(string $reference): ?array
    {
        $privateKey = (string) config('services.wompi.private_key');

        if ($privateKey === '') {
            return null;
        }

        try {
            $response = Http::timeout(15)
                ->withToken($privateKey)
                ->get(config('services.wompi.base_url').'/transactions', ['reference' => $reference]);
        } catch (\Throwable $e) {
            Log::warning('Wompi: no se pudo consultar la referencia', ['reference' => $reference, 'error' => $e->getMessage()]);

            return null;
        }

        $transactions = $response->successful() ? $response->json('data', []) : [];

        $matching = collect(is_array($transactions) ? $transactions : [])
            ->filter(fn ($tx): bool => is_array($tx) && ($tx['reference'] ?? null) === $reference)
            // Si hubo varios intentos con la misma referencia, manda el aprobado; si no, el mas reciente.
            ->sortByDesc(fn (array $tx): string => (($tx['status'] ?? '') === 'APPROVED' ? '1' : '0').($tx['created_at'] ?? ''));

        return $matching->first();
    }
}
