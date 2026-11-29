<?php

namespace App\Models;

use App\Models\Scopes\FirmScope;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'document_type',
    'document_number',
    'first_name',
    'last_name',
    'email',
    'phone',
    'whatsapp_enabled',
    'address',
    'city',
    'notes',
    'user_id',
    'firm_id',
    'is_demo',
    'process_monitoring_enabled',
    'process_monitoring_last_at',
    'process_monitoring_known',
])]
#[ScopedBy(FirmScope::class)]
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * La vigilancia de procesos nuevos viene activa: el abogado la apaga en la ficha del cliente
     * o con "Desactivar vigilancia" en la lista. Sin el plan que la incluye, no se consulta nada.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'process_monitoring_enabled' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_demo' => 'boolean',
            'whatsapp_enabled' => 'boolean',
            'whatsapp_consent_at' => 'datetime',
            'process_monitoring_enabled' => 'boolean',
            'process_monitoring_last_at' => 'datetime',
            'process_monitoring_known' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Constancia de la autorizacion para avisos por WhatsApp (Ley 1581 de 2012).
        static::saving(function (Client $client): void {
            if ($client->isDirty('whatsapp_enabled')) {
                $client->whatsapp_consent_at = $client->whatsapp_enabled ? now() : null;
            }
        });
    }

    /**
     * Numero al que el canal de WhatsApp envia los avisos: solo con autorizacion
     * del cliente y nunca para clientes de ejemplo.
     */
    public function routeNotificationForWhatsapp(): ?string
    {
        if (! $this->whatsapp_enabled || $this->is_demo || blank($this->phone)) {
            return null;
        }

        return $this->phone;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function legalCases(): HasMany
    {
        return $this->hasMany(LegalCase::class);
    }

    /**
     * Codigo de tipo de documento que usa la consulta de la Rama Judicial.
     */
    public function ramaDocumentTypeCode(): int
    {
        return match ($this->document_type) {
            'CE' => 2,
            'NIT' => 3,
            'PP' => 4,
            'TI' => 5,
            default => 1,
        };
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }
}
