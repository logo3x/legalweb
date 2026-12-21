<?php

use Database\Seeders\MassEmailTemplatesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Auditoria previa al lanzamiento (Ley 1480, publicidad engañosa): se desactivan las plantillas
 * con ofertas, cifras o testimonios que no existen, y se corrigen los textos de referidos y de
 * dos tips. Las demas plantillas no se tocan, para no pisar cambios hechos desde el panel.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const DEACTIVATE = [
        'Fin de prueba gratuita - oferta especial',
        'Inactivo 90 dias - antes de archivar',
        'Suscripcion anual con descuento',
        'Black Friday - oferta limitada',
        'Caso de exito - cliente real',
        'Webinar gratuito - IA juridica',
        'Cumple de LegalWeb',
    ];

    /** @var list<string> */
    private const REWRITE = [
        'Programa de referidos',
        'Tip - como nunca perder un termino procesal',
        'Tip - portal del cliente reduce llamadas',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('mass_email_templates')) {
            return;
        }

        DB::table('mass_email_templates')
            ->whereIn('name', self::DEACTIVATE)
            ->update(['is_active' => false, 'updated_at' => now()]);

        foreach ((new MassEmailTemplatesSeeder)->templates() as $template) {
            if (! in_array($template['name'], self::REWRITE, true)) {
                continue;
            }

            DB::table('mass_email_templates')
                ->where('name', $template['name'])
                ->update([
                    'subject' => $template['subject'],
                    'body' => $template['body'],
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Las plantillas desactivadas se pueden reactivar a mano desde Correos masivos > Plantillas.
    }
};
