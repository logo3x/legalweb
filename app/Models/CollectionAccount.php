<?php

namespace App\Models;

use Database\Factories\CollectionAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cuenta de cobro emitida al cliente de un caso. Guarda una copia de los datos de la firma
 * (issuer), del cliente (customer) y del detalle (lines) para que el documento no cambie si luego se editan.
 */
#[Fillable([
    'firm_id',
    'legal_case_id',
    'user_id',
    'number',
    'issued_on',
    'due_on',
    'concept',
    'total',
    'status',
    'paid_at',
    'voided_at',
    'issuer',
    'customer',
    'lines',
])]
class CollectionAccount extends Model
{
    /** @use HasFactory<CollectionAccountFactory> */
    use HasFactory;

    public const STATUSES = [
        'emitida' => 'Pendiente de pago',
        'pagada' => 'Pagada',
        'anulada' => 'Anulada',
    ];

    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'due_on' => 'date',
            'total' => 'decimal:2',
            'paid_at' => 'datetime',
            'voided_at' => 'datetime',
            'issuer' => 'array',
            'customer' => 'array',
            'lines' => 'array',
        ];
    }

    public function firm(): BelongsTo
    {
        return $this->belongsTo(Firm::class);
    }

    public function legalCase(): BelongsTo
    {
        return $this->belongsTo(LegalCase::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(BillingEntry::class);
    }

    /**
     * Numero con ceros a la izquierda, como se imprime: 0007.
     */
    public function formattedNumber(): string
    {
        return str_pad((string) $this->number, 4, '0', STR_PAD_LEFT);
    }

    public function isVoided(): bool
    {
        return $this->status === 'anulada';
    }
}
