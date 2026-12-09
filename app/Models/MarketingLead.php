<?php

namespace App\Models;

use Database\Factories\MarketingLeadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

/**
 * Persona que dejo su correo en una herramienta publica y autorizo el tratamiento.
 */
class MarketingLead extends Model
{
    /** @use HasFactory<MarketingLeadFactory> */
    use HasFactory, Notifiable;

    public const CONSENT_TEXT = 'Autorizo a LegalWeb a tratar mi nombre y correo para enviarme este resultado y contenido útil para la gestión de procesos judiciales, según la Política de privacidad. Puedo darme de baja en cualquier momento.';

    protected $fillable = [
        'email',
        'name',
        'source',
        'consent_at',
        'consent_text',
        'ip_address',
        'uses_count',
        'last_used_at',
        'unsubscribed_at',
    ];

    protected function casts(): array
    {
        return [
            'consent_at' => 'datetime',
            'last_used_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }
}
