<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Un solo aviso para todos los cambios: planes por procesos vigilados (1 de febrero de 2027),
 * Terminos 3.5 y Politica de privacidad (12 de enero de 2027). Se envia desde Correos masivos
 * al menos 15 dias antes del 12 de enero (Decreto 1377 de 2013 y seccion 18 de los terminos).
 */
return new class extends Migration
{
    private const NAME = 'Aviso - cambios en planes y términos (feb 2027)';

    private const OLD_NAME = 'Aviso - cambios en planes y terminos (feb 2027)';

    public function up(): void
    {
        if (! Schema::hasTable('mass_email_templates')) {
            return;
        }

        $template = [
            'category' => 'general',
            'subject' => 'Cambios en los términos, la privacidad y los planes de LegalWeb',
            'body' => <<<'HTML'
<h2>{{first_name}}, le contamos con tiempo lo que cambia en LegalWeb.</h2>

<h3>1. Términos y Condiciones 3.5 y Política de privacidad, desde el 12 de enero de 2027</h3>
<ul class="lw-check-list">
    <li><strong>Quién presta el servicio:</strong> publicamos los datos del responsable de LegalWeb y el horario de atención.</li>
    <li><strong>Precio final y retracto:</strong> los precios son el valor total en pesos colombianos, sin cargos adicionales, y puede retractarse dentro de los 5 días hábiles siguientes a un pago con devolución total.</li>
    <li><strong>Cancelar es simple:</strong> basta con no renovar; su plan sigue hasta la fecha pagada y luego pasa al Gratuito sin perder información. También explicamos cómo pedir que eliminemos su cuenta.</li>
    <li><strong>Correos de LegalWeb:</strong> además de los avisos de sus procesos, le podremos enviar guías de uso, novedades y ofertas. Puede darse de baja con el enlace al final de cada correo; los avisos de su cuenta y de sus procesos no se afectan.</li>
    <li><strong>Cookies:</strong> Google Analytics y el Pixel de Meta solo se activan si usted los acepta en el aviso de cookies.</li>
    <li><strong>Proveedores:</strong> detallamos quién nos ayuda a prestar el servicio (alojamiento, correo, Google, Wompi, inteligencia artificial y WhatsApp) y que algunos están en Estados Unidos.</li>
</ul>

<h3>2. Planes por procesos vigilados, desde el 1 de febrero de 2027</h3>
<ul class="lw-check-list">
    <li><strong>Gratuito, para siempre:</strong> 3 procesos vigilados con revisión diaria, 1 usuario y 5 consultas de IA al mes.</li>
    <li><strong>Nuevo plan Básico:</strong> $29.900 al mes por hasta 20 procesos vigilados.</li>
    <li>Individual, Profesional y Firma siguen igual.</li>
</ul>

<div class="lw-callout">
    <strong>No se borra nada.</strong> Si tiene más procesos de los que vigila su plan, los demás se conservan completos, pero quedan sin vigilancia: no los consultaremos ni le avisaremos de sus actuaciones. Usted elige cuáles vigilar y puede cambiarlos; al mejorar el plan se vuelven a vigilar en cuanto se confirma el pago.
</div>

<p>Puede leer los textos completos en los <a href="{{site_url}}/portal/terminos">Términos y Condiciones</a> y en la <a href="{{site_url}}/portal/privacidad">Política de privacidad</a>. Si sigue usando LegalWeb después de esas fechas, entendemos que acepta los cambios. Si no está de acuerdo, puede dejar de usar el servicio o pedirnos que eliminemos su cuenta respondiendo este correo.</p>

<p style="text-align:center;margin:24px 0;">
    <a href="{{login_url}}" class="lw-btn-primary">Ver mi plan</a>
</p>

<p class="small">Si tiene dudas, responda este correo y le ayudamos.</p>
HTML,
            'is_active' => true,
            'updated_at' => now(),
        ];

        $query = DB::table('mass_email_templates')->whereIn('name', [self::OLD_NAME, self::NAME]);

        if ($query->exists()) {
            $query->update($template + ['name' => self::NAME]);
        } else {
            DB::table('mass_email_templates')->insert($template + ['name' => self::NAME, 'created_at' => now()]);
        }
    }

    public function down(): void
    {
        // El texto anterior queda en la migracion 2026_11_28_111254_add_plans_terms_notice_template.
    }
};
