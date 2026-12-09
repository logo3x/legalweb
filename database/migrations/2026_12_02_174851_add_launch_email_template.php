<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Correo de lanzamiento (fin de la vacancia judicial, enero de 2027) para las firmas ya registradas.
 * Se envia desde Super Admin > Correos masivos; el aviso legal de planes y terminos va aparte y antes.
 */
return new class extends Migration
{
    private const NAME = 'Lanzamiento enero 2027 - novedades de LegalWeb';

    public function up(): void
    {
        if (! Schema::hasTable('mass_email_templates')) {
            return;
        }

        $template = [
            'category' => 'general',
            'subject' => '{{first_name}}, LegalWeb está listo para el regreso de la vacancia',
            'body' => <<<'HTML'
<h2>{{first_name}}, los despachos vuelven a abrir y LegalWeb está listo para acompañarle.</h2>
<p>Gracias por registrarse durante nuestra etapa inicial. Con lo que nos contaron los primeros abogados que lo probaron, preparamos estas novedades para el regreso de la vacancia judicial:</p>

<ul class="lw-check-list">
    <li><strong>Vigilancia cada noche en la Rama Judicial y en SAMAI:</strong> le avisamos por correo solo cuando hay una actuación nueva.</li>
    <li><strong>Términos en días hábiles</strong> con festivos, vacancia judicial y Semana Santa, y recordatorios antes de cada vencimiento.</li>
    <li><strong>Portal del cliente:</strong> su cliente ve en lenguaje claro la etapa de su proceso y los documentos que debe aportar, sin llamarle a preguntar.</li>
    <li><strong>Informe mensual en PDF</strong> para cada cliente, con el logo de su firma.</li>
    <li><strong>Cuentas de cobro en PDF</strong> con número consecutivo, valor en letras y sus datos bancarios.</li>
    <li><strong>Su agenda en Google Calendar, Outlook o el celular</strong>, con los vencimientos y recordatorios de sus procesos.</li>
</ul>

<div class="lw-callout">
    <strong>Empiece por un proceso.</strong> Cargue el número de radicado de 23 dígitos de un proceso activo: esa misma noche LegalWeb lo consulta y, desde ahí, le avisa de cada novedad. Toma menos de un minuto.
</div>

<p style="text-align:center;margin:24px 0;">
    <a href="{{login_url}}" class="lw-btn-primary">Cargar mi primer proceso</a>
</p>

<p><strong>¿Conoce a un colega al que le sirva?</strong> En <a href="{{site_url}}/admin/invitar-colegas">Invitar colegas</a> encuentra su enlace personal: su colega recibe 10 % de descuento en su primer pago y usted gana un mes gratis cuando ese pago se aprueba.</p>

<p>También puede consultar gratis la <a href="{{site_url}}/herramientas/calculadora-de-terminos">calculadora de términos</a> y las <a href="{{site_url}}/guias">guías prácticas</a> sobre recursos, notificaciones y tutelas.</p>

<p class="small">Si tiene una duda o algo no le funcionó, responda este correo: lo leemos personalmente.</p>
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
