<?php

namespace App\Services;

use App\Models\BillingEntry;
use App\Models\CollectionAccount;
use App\Models\Firm;
use App\Models\LegalCase;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use InvalidArgumentException;

/**
 * Cuentas de cobro: emitir (con numero consecutivo por firma), marcar pagadas, anular y generar el PDF.
 */
class CollectionAccountService
{
    /**
     * Entradas facturables del caso que todavia no se han cobrado ni incluido en otra cuenta.
     *
     * @return Collection<int, BillingEntry>
     */
    public function pendingEntries(LegalCase $case): Collection
    {
        return $case->billingEntries()
            ->where('is_billable', true)
            ->where('is_billed', false)
            ->whereNull('collection_account_id')
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * Emite la cuenta de cobro con las entradas elegidas (solo se aceptan entradas pendientes del caso).
     *
     * @param  list<int>  $entryIds
     */
    public function issue(LegalCase $case, User $user, array $entryIds, Carbon $issuedOn, ?Carbon $dueOn, string $concept): CollectionAccount
    {
        $entries = $this->pendingEntries($case)->whereIn('id', array_map('intval', $entryIds))->values();

        if ($entries->isEmpty()) {
            throw new InvalidArgumentException('No hay entradas pendientes para cobrar.');
        }

        $case->loadMissing('client');
        $firm = Firm::findOrFail($case->firm_id);

        return DB::transaction(function () use ($case, $user, $entries, $issuedOn, $dueOn, $concept, $firm): CollectionAccount {
            $number = (int) CollectionAccount::query()->where('firm_id', $firm->id)->lockForUpdate()->max('number') + 1;

            $account = CollectionAccount::create([
                'firm_id' => $firm->id,
                'legal_case_id' => $case->id,
                'user_id' => $user->id,
                'number' => $number,
                'issued_on' => $issuedOn->toDateString(),
                'due_on' => $dueOn?->toDateString(),
                'concept' => trim($concept),
                'total' => $entries->sum(fn (BillingEntry $entry): float => (float) $entry->amount),
                'status' => 'emitida',
                'issuer' => $this->issuerData($firm, $user),
                'customer' => $this->customerData($case),
                'lines' => $entries->map(fn (BillingEntry $entry): array => [
                    'date' => $entry->entry_date?->toDateString(),
                    'type' => $entry->type,
                    'description' => $entry->description,
                    'hours' => $entry->hours !== null ? (float) $entry->hours : null,
                    'amount' => (float) $entry->amount,
                ])->all(),
            ]);

            BillingEntry::query()->whereIn('id', $entries->pluck('id'))->update(['collection_account_id' => $account->id]);

            return $account;
        });
    }

    /**
     * El cliente pago: la cuenta queda pagada y sus entradas, cobradas.
     */
    public function markPaid(CollectionAccount $account): void
    {
        DB::transaction(function () use ($account): void {
            $account->update(['status' => 'pagada', 'paid_at' => now()]);
            $account->entries()->update(['is_billed' => true]);
        });
    }

    /**
     * Anula la cuenta: el numero no se reutiliza y las entradas quedan libres para cobrarse de nuevo.
     */
    public function void(CollectionAccount $account): void
    {
        DB::transaction(function () use ($account): void {
            $account->entries()->update(['collection_account_id' => null, 'is_billed' => false]);
            $account->update(['status' => 'anulada', 'voided_at' => now(), 'paid_at' => null]);
        });
    }

    public function pdf(CollectionAccount $account): DomPdf
    {
        return Pdf::loadView('reports.collection-account', [
            'account' => $account,
            'logo' => $this->logoDataUri($account->firm),
            'totalInWords' => self::amountInWords((float) $account->total),
        ])->setPaper('letter');
    }

    public function fileName(CollectionAccount $account): string
    {
        return 'Cuenta_de_cobro_'.$account->formattedNumber().'.pdf';
    }

    /**
     * Valor en letras para la cuenta de cobro: 1250000 -> "UN MILLÓN DOSCIENTOS CINCUENTA MIL PESOS M/CTE".
     */
    public static function amountInWords(float $amount): string
    {
        $pesos = (int) round($amount);
        // ICU mete guiones suaves invisibles en algunas palabras ("ocho\u{AD}cientos"): se quitan.
        $words = str_replace("\u{AD}", '', Number::spell($pesos, locale: 'es'));

        // "veintiún mil" ya lo resuelve ICU; falta el apocope al final ("uno pesos" -> "un pesos", "veintiuno" -> "veintiún").
        $words = preg_replace(['/veintiuno$/u', '/uno$/u'], ['veintiún', 'un'], $words);
        $currency = $pesos === 1 ? 'PESO' : 'PESOS';

        // "un millón pesos" se escribe "un millón de pesos".
        if (preg_match('/(millón|millones)$/u', $words)) {
            $currency = 'DE '.$currency;
        }

        return mb_strtoupper($words.' '.$currency.' M/CTE');
    }

    /**
     * @return array<string, ?string>
     */
    private function issuerData(Firm $firm, User $user): array
    {
        return [
            'name' => $firm->legal_name ?: $firm->name,
            'trade_name' => $firm->name,
            'document' => $firm->nit ? 'NIT '.$firm->nit : null,
            'address' => $firm->address,
            'city' => $firm->city,
            'phone' => $firm->phone,
            'email' => $firm->email,
            'bank_name' => $firm->bank_name,
            'bank_account_type' => $firm->bank_account_type,
            'bank_account_number' => $firm->bank_account_number,
            'bank_account_holder' => $firm->bank_account_holder,
            'notes' => $firm->billing_notes,
            'signer' => $user->name,
        ];
    }

    /**
     * @return array<string, ?string>
     */
    private function customerData(LegalCase $case): array
    {
        $client = $case->client;

        return [
            'name' => $client?->full_name,
            'document' => $client?->document_number ? trim(($client->document_type ?? '').' '.$client->document_number) : null,
            'address' => $client?->address,
            'city' => $client?->city,
            'email' => $client?->email,
            'phone' => $client?->phone,
            'case_number' => $case->case_number,
            'case_title' => $case->title,
            'external_case_number' => $case->external_case_number,
        ];
    }

    /**
     * Logo de la firma incrustado en el PDF (solo PNG o JPG).
     */
    private function logoDataUri(?Firm $firm): ?string
    {
        if (! $firm?->logo_path) {
            return null;
        }

        $mime = match (strtolower(pathinfo($firm->logo_path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            default => null,
        };

        $disk = Storage::disk('public');

        if (! $mime || ! $disk->exists($firm->logo_path)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($disk->get($firm->logo_path));
    }
}
