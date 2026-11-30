<?php

namespace App\Models;

use Database\Factories\ProspectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Persona o institucion a la que LegalWeb contacta uno a uno (prospeccion y alianzas).
 */
#[Fillable([
    'name',
    'type',
    'organization',
    'city',
    'specialty',
    'channel',
    'profile_url',
    'email',
    'phone',
    'status',
    'notes',
    'discount_code',
    'contact_count',
    'last_contacted_at',
    'next_follow_up_at',
])]
class Prospect extends Model
{
    /** @use HasFactory<ProspectFactory> */
    use HasFactory;

    /** Maximo de mensajes (primer contacto + seguimientos) a una misma persona. */
    public const MAX_CONTACTS = 3;

    public const TYPES = [
        'abogado' => 'Abogado independiente',
        'firma' => 'Firma o despacho',
        'colegio' => 'Colegio o asociación de abogados',
        'universidad' => 'Universidad / facultad de derecho',
        'consultorio' => 'Consultorio jurídico',
        'otro' => 'Otro aliado',
    ];

    /** Tipos que son instituciones (se les puede escribir al correo institucional). */
    public const INSTITUTION_TYPES = ['colegio', 'universidad', 'consultorio', 'otro'];

    public const CHANNELS = [
        'linkedin' => 'LinkedIn',
        'correo' => 'Correo',
        'whatsapp' => 'WhatsApp',
        'presencial' => 'Presencial / llamada',
    ];

    public const STATUSES = [
        'por_contactar' => 'Por contactar',
        'contactado' => 'Contactado',
        'respondio' => 'Respondió',
        'reunion' => 'Reunión agendada',
        'aliado' => 'Aliado',
        'cliente' => 'Cliente',
        'descartado' => 'Descartado',
    ];

    protected function casts(): array
    {
        return [
            'contact_count' => 'integer',
            'last_contacted_at' => 'datetime',
            'next_follow_up_at' => 'date',
        ];
    }

    public function isInstitution(): bool
    {
        return in_array($this->type, self::INSTITUTION_TYPES, true);
    }

    /**
     * Prospectos nuevos listos para el primer contacto hoy.
     *
     * @param  Builder<Prospect>  $query
     */
    public function scopeReadyForFirstContact(Builder $query): void
    {
        $query->where('status', 'por_contactar')
            ->where(fn (Builder $q) => $q->whereNull('next_follow_up_at')->orWhereDate('next_follow_up_at', '<=', today()));
    }

    /**
     * Contactados que no han respondido y a los que hoy les toca seguimiento.
     *
     * @param  Builder<Prospect>  $query
     */
    public function scopeDueForFollowUp(Builder $query): void
    {
        $query->where('status', 'contactado')
            ->where('contact_count', '<', self::MAX_CONTACTS)
            ->whereNotNull('next_follow_up_at')
            ->whereDate('next_follow_up_at', '<=', today());
    }

    /**
     * Registra un mensaje enviado y programa el siguiente seguimiento (si quedan).
     */
    public function markContacted(int $followUpDays = 5): void
    {
        $count = $this->contact_count + 1;

        $this->forceFill([
            'status' => in_array($this->status, ['por_contactar', 'contactado'], true) ? 'contactado' : $this->status,
            'contact_count' => $count,
            'last_contacted_at' => now(),
            'next_follow_up_at' => $count < self::MAX_CONTACTS ? today()->addDays(max(1, $followUpDays)) : null,
        ])->save();
    }
}
