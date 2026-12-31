<?php

namespace App\Models;

use Database\Factories\PaymentTestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pago de prueba de la pasarela Wompi hecho por el superadmin. Nunca activa planes.
 */
class PaymentTest extends Model
{
    /** @use HasFactory<PaymentTestFactory> */
    use HasFactory;

    public const STATUSES = [
        'pending' => 'Pendiente',
        'approved' => 'Aprobado',
        'declined' => 'Rechazado',
        'voided' => 'Anulado',
        'error' => 'Error',
    ];

    protected $fillable = [
        'user_id',
        'reference',
        'amount_in_cents',
        'environment',
        'status',
        'wompi_transaction_id',
        'payment_method',
        'status_message',
        'checked_at',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_in_cents' => 'integer',
            'checked_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Actualiza la prueba con la transaccion consultada en la API de Wompi. Ignora transacciones
     * de otra referencia o de otro monto (no se confia en datos que no coinciden).
     *
     * @param  array<string, mixed>  $transaction
     */
    public function applyTransaction(array $transaction): bool
    {
        if (($transaction['reference'] ?? null) !== $this->reference
            || (int) ($transaction['amount_in_cents'] ?? -1) !== $this->amount_in_cents) {
            return false;
        }

        $status = strtolower((string) ($transaction['status'] ?? 'pending'));

        $this->fill([
            'status' => array_key_exists($status, self::STATUSES) ? $status : 'pending',
            'wompi_transaction_id' => $transaction['id'] ?? $this->wompi_transaction_id,
            'payment_method' => $transaction['payment_method_type'] ?? $this->payment_method,
            'status_message' => isset($transaction['status_message']) ? mb_substr((string) $transaction['status_message'], 0, 250) : $this->status_message,
            'checked_at' => now(),
        ]);

        if ($this->status === 'approved' && $this->approved_at === null) {
            $this->approved_at = now();
        }

        return $this->save();
    }
}
