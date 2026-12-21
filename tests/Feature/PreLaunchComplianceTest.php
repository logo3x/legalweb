<?php

namespace Tests\Feature;

use App\Filament\Resources\MassEmailCampaigns\Pages\ListMassEmailCampaigns;
use App\Jobs\SendMassEmailCampaign;
use App\Models\MassEmailCampaign;
use App\Models\MassEmailTemplate;
use App\Models\User;
use App\Services\CommercialContactWindow;
use Database\Seeders\MassEmailTemplatesSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Ajustes de la auditoria previa al lanzamiento: Ley 1480 (proveedor, precio, retracto,
 * publicidad veraz), Ley 1581 (privacidad y cookies) y Ley 2300 (horario de contacto).
 */
class PreLaunchComplianceTest extends TestCase
{
    use RefreshDatabase;

    public function test_terms_identify_the_provider_and_explain_price_retracto_and_cancellation(): void
    {
        config(['services.legal' => [
            'owner_name' => 'Ana Prueba Ruiz',
            'owner_id' => 'C.C. 1.000.000.000',
            'address' => 'Calle 1 # 2-3',
            'city' => 'Barrancabermeja, Santander, Colombia',
            'phone' => '300 000 0000',
            'email' => 'soporte@example.co',
        ]]);

        $this->get(route('portal.terms'))
            ->assertOk()
            ->assertSee('Version 3.5')
            ->assertSee('Ana Prueba Ruiz')
            ->assertSee('C.C. 1.000.000.000')
            ->assertSee('Calle 1 # 2-3, Barrancabermeja')
            ->assertSee('soporte@example.co')
            ->assertSee('Derecho de retracto')
            ->assertSee('cinco (5) dias habiles', false)
            ->assertSee('sin cargos adicionales')
            ->assertSee('Cancelar el plan de pago')
            ->assertSee('Eliminar la cuenta');
    }

    public function test_terms_hide_the_optional_provider_data_when_not_configured(): void
    {
        config(['services.legal.owner_name' => null, 'services.legal.phone' => null]);

        $this->get(route('portal.terms'))
            ->assertOk()
            ->assertDontSee('Proveedor:')
            ->assertDontSee('Telefono:')
            ->assertSee('legalwebco@gmail.com');
    }

    public function test_privacy_policy_names_the_real_controller_and_the_sic(): void
    {
        config(['services.legal.owner_name' => 'Ana Prueba Ruiz']);

        $this->get(route('portal.privacy'))
            ->assertOk()
            ->assertSee('Ana Prueba Ruiz (persona natural)')
            ->assertDontSee('S.A.S.')
            ->assertDontSee('tarjeta profesional')
            ->assertDontSee('en reposo')
            ->assertSee('Contactos profesionales')
            ->assertSee('Wompi')
            ->assertSee('solo si el visitante lo acepta', false)
            ->assertSee('Carrera 7 No. 31A-36, Bogota D.C.')
            ->assertSee('contactenos@sic.gov.co');
    }

    public function test_landing_tells_the_visitor_what_they_accept_and_avoids_unbacked_claims(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Al crear su cuenta acepta los', false)
            ->assertSee('sin cargos adicionales')
            ->assertSee('Cookies')
            ->assertDontSee('totalmente editables')
            ->assertDontSee('sus datos se conservan siempre')
            ->assertDontSee('Conectado con la Rama Judicial');
    }

    public function test_templates_with_fake_offers_or_figures_are_inactive(): void
    {
        $this->seed(MassEmailTemplatesSeeder::class);
        MassEmailTemplate::query()->update(['is_active' => true]);

        (require database_path('migrations/2026_12_21_085939_review_mass_email_templates_for_launch.php'))->up();

        foreach (['Black Friday - oferta limitada', 'Caso de exito - cliente real', 'Cumple de LegalWeb', 'Suscripcion anual con descuento'] as $name) {
            $this->assertFalse(MassEmailTemplate::where('name', $name)->first()->is_active, $name);
        }

        $active = MassEmailTemplate::where('is_active', true)->get();
        foreach ($active as $template) {
            $this->assertStringNotContainsString('70%', $template->subject.$template->body, $template->name);
            $this->assertStringNotContainsString('No hay limite', $template->body, $template->name);
        }

        $referral = MassEmailTemplate::where('name', 'Programa de referidos')->first();
        $this->assertStringContainsString('10% de descuento en ese primer pago', $referral->body);
        $this->assertStringContainsString('12 meses gratis al ano', $referral->body);
    }

    public function test_the_notice_template_covers_terms_privacy_and_plans(): void
    {
        $template = MassEmailTemplate::where('name', 'Aviso - cambios en planes y términos (feb 2027)')->first();

        $this->assertNotNull($template);
        $this->assertTrue($template->is_active);
        $this->assertStringContainsString('12 de enero de 2027', $template->body);
        $this->assertStringContainsString('retractarse', $template->body);
        $this->assertStringContainsString('1 de febrero de 2027', $template->body);
    }

    public function test_commercial_contact_window_follows_ley_2300(): void
    {
        $window = app(CommercialContactWindow::class);
        $at = fn (string $date): Carbon => Carbon::parse($date, 'America/Bogota');

        $this->assertTrue($window->isOpen($at('2026-12-01 07:00')));  // martes
        $this->assertTrue($window->isOpen($at('2026-12-01 18:59')));
        $this->assertFalse($window->isOpen($at('2026-12-01 19:00')));
        $this->assertFalse($window->isOpen($at('2026-12-01 06:59')));
        $this->assertTrue($window->isOpen($at('2026-12-05 08:00')));  // sabado
        $this->assertFalse($window->isOpen($at('2026-12-05 15:00')));
        $this->assertFalse($window->isOpen($at('2026-12-06 10:00')));  // domingo
        $this->assertFalse($window->isOpen($at('2026-12-08 10:00')));  // festivo
    }

    public function test_campaigns_cannot_be_sent_outside_the_allowed_hours(): void
    {
        Queue::fake();
        Filament::setCurrentPanel('admin');
        $admin = User::factory()->create(['role' => 'superadmin', 'firm_id' => null]);
        $campaign = MassEmailCampaign::create([
            'user_id' => $admin->id,
            'subject' => 'Novedades',
            'body' => 'Hola',
            'audience_type' => 'all',
            'status' => 'borrador',
        ]);

        $this->actingAs($admin);

        $this->travelTo(Carbon::parse('2026-12-06 10:00', 'America/Bogota')); // domingo
        Livewire::test(ListMassEmailCampaigns::class)->callTableAction('enviar_ahora', $campaign);
        Queue::assertNothingPushed();
        $this->assertSame('borrador', $campaign->fresh()->status);

        $this->travelTo(Carbon::parse('2026-12-07 10:00', 'America/Bogota')); // lunes
        Livewire::test(ListMassEmailCampaigns::class)->callTableAction('enviar_ahora', $campaign);
        Queue::assertPushed(SendMassEmailCampaign::class);
    }
}
