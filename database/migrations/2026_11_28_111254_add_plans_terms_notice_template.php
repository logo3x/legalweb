<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aviso a los usuarios del cambio de planes y terminos (version 3.4), para enviar desde Campanas
 * con al menos 30 dias de anticipacion: los limites del plan Gratuito aplican desde el 1 de febrero de 2027.
 */
return new class extends Migration
{
    private const NAME = 'Aviso - cambios en planes y terminos (feb 2027)';

    public function up(): void
    {
        if (! Schema::hasTable('mass_email_templates')) {
            return;
        }

        $template = [
            'category' => 'general',
            'subject' => 'Cambios en los planes de LegalWeb desde el 1 de febrero de 2027',
            'body' => <<<'HTML'
<h2>{{first_name}}, le contamos con tiempo lo que cambia en los planes.</h2>
<p>Desde el <strong>1 de febrero de 2027</strong> los planes de LegalWeb se miden por <strong>procesos vigilados</strong>: los procesos que LegalWeb consulta cada día en la Rama Judicial o en SAMAI y de los que le avisa.</p>

<ul class="lw-check-list">
    <li><strong>Gratuito, para siempre:</strong> 3 procesos vigilados con revisión diaria, 1 usuario y 5 consultas de IA al mes.</li>
    <li><strong>Nuevo plan Básico:</strong> $29.900 al mes por hasta 20 procesos vigilados.</li>
    <li>Individual, Profesional y Firma siguen igual.</li>
</ul>

<div class="lw-callout">
    <strong>No se borra nada.</strong> Si tiene más procesos de los que vigila su plan, los demás se conservan completos, pero quedan sin vigilancia: no los consultaremos ni le avisaremos de sus actuaciones. Usted elige cuáles vigilar y puede cambiarlos; al mejorar el plan se vuelven a vigilar en cuanto se confirma el pago.
</div>

<p>Actualizamos los <a href="{{site_url}}/portal/terminos">Términos y Condiciones</a> (versión 3.4) para incluir estas reglas. Si sigue usando LegalWeb después del 1 de febrero de 2027, entendemos que las acepta.</p>

<p style="text-align:center;margin:24px 0;">
    <a href="{{login_url}}" class="lw-btn-primary">Ver mi plan</a>
</p>

<p class="small">Si tiene dudas, responda este correo y le ayudamos.</p>
HTML,
            'is_active' => true,
            'updated_at' => now(),
        ];

        if (DB::table('mass_email_templates')->where('name', self::NAME)->exists()) {
            DB::table('mass_email_templates')->where('name', self::NAME)->update($template);
        } else {
            DB::table('mass_email_templates')->insert($template + ['name' => self::NAME, 'created_at' => now()]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mass_email_templates')) {
            DB::table('mass_email_templates')->where('name', self::NAME)->delete();
        }
    }
};
