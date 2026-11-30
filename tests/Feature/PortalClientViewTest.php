<?php

namespace Tests\Feature;

use App\Models\CaseEvent;
use App\Models\CaseFlow;
use App\Models\Document;
use App\Models\Firm;
use App\Models\FlowStep;
use App\Models\LegalCase;
use App\Models\User;
use App\Notifications\PortalAccessNotification;
use App\Services\CaseFlowAssigner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Portal del cliente: resumen de en que va el proceso, novedades completas y errores
 * del enlace de documentos junto al campo.
 */
class PortalClientViewTest extends TestCase
{
    use RefreshDatabase;

    private LegalCase $case;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('es');
        $user = User::factory()->create(['firm_id' => Firm::factory()->create()->id, 'role' => 'admin']);
        $this->case = LegalCase::factory()->create([
            'firm_id' => $user->firm_id,
            'user_id' => $user->id,
            'portal_token' => str_repeat('b', 64),
            'portal_enabled' => true,
        ]);
    }

    private function portal()
    {
        return $this->withSession(["portal_accepted_{$this->case->id}" => true])
            ->get(route('portal.show', $this->case->portal_token));
    }

    public function test_summary_shows_the_current_stage_and_the_latest_news(): void
    {
        $flow = CaseFlow::factory()->create(['name' => 'Proceso Verbal Sumario']);
        foreach (['Presentación de la demanda', 'Admisión', 'Contestación'] as $i => $name) {
            FlowStep::factory()->create(['case_flow_id' => $flow->id, 'name' => $name, 'order' => $i + 1]);
        }
        app(CaseFlowAssigner::class)->apply($this->case, $flow, $flow->steps()->where('order', 2)->value('id'));

        CaseEvent::factory()->create(['legal_case_id' => $this->case->id, 'title' => 'Auto admite demanda', 'event_date' => '2026-11-20', 'description' => str_repeat('Texto largo de la anotación. ', 12)]);

        $this->portal()
            ->assertOk()
            ->assertSeeInOrder(['Etapa actual', 'Admisión', 'Etapa 2 de 3', 'Última novedad', 'Auto admite demanda', '20 de noviembre de 2026'])
            ->assertSee('Aquí va su proceso')
            ->assertSee('Leer completo')
            ->assertSee('nov. 2026');
    }

    public function test_invalid_document_link_shows_the_error_next_to_that_document(): void
    {
        $document = Document::factory()->create(['legal_case_id' => $this->case->id, 'name' => 'Cédula ampliada', 'responsible' => 'cliente', 'status' => 'pendiente']);

        $this->withSession(["portal_accepted_{$this->case->id}" => true])
            ->from(route('portal.show', $this->case->portal_token))
            ->post(route('portal.document.link', ['token' => $this->case->portal_token, 'document' => $document->id]), [
                'document_id' => $document->id,
                'external_url' => 'mi cedula',
            ])
            ->assertRedirect(route('portal.show', $this->case->portal_token));

        $this->withSession(["portal_accepted_{$this->case->id}" => true])
            ->followingRedirects()
            ->from(route('portal.show', $this->case->portal_token))
            ->post(route('portal.document.link', ['token' => $this->case->portal_token, 'document' => $document->id]), [
                'document_id' => $document->id,
                'external_url' => 'mi cedula',
            ])
            ->assertSee('No pudimos guardar el enlace')
            ->assertSee('El enlace no es válido', false)
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_lawyer_gets_a_bell_notification_when_the_client_opens_the_portal(): void
    {
        $this->case->update(['title' => 'Demanda laboral']);

        $this->portal()->assertOk();
        $this->portal()->assertOk();

        $notifications = $this->case->user->fresh()->notifications;
        $this->assertCount(1, $notifications);
        $this->assertSame(PortalAccessNotification::class, $notifications->first()->type);
        $this->assertStringContainsString('volvió a consultar el portal', $notifications->first()->data['title']);
        $this->assertStringContainsString('Demanda laboral', $notifications->first()->data['body']);

        $this->travel(25)->hours();
        $this->portal()->assertOk();
        $this->assertCount(2, $this->case->user->fresh()->notifications);
    }

    public function test_accepting_terms_sends_bell_and_mail_once_without_a_second_bell_for_the_visit(): void
    {
        Notification::fake();

        $this->post(route('portal.accept', $this->case->portal_token))
            ->assertRedirect(route('portal.show', $this->case->portal_token));
        $this->portal()->assertOk();

        Notification::assertSentToTimes($this->case->user, PortalAccessNotification::class, 1);
        Notification::assertSentTo($this->case->user, PortalAccessNotification::class,
            fn (PortalAccessNotification $n, array $channels): bool => $n->acceptedTerms && in_array('database', $channels, true) && in_array('mail', $channels, true));
    }

    public function test_landing_before_accepting_terms_does_not_notify(): void
    {
        Notification::fake();

        $this->get(route('portal.show', $this->case->portal_token))->assertOk();

        Notification::assertNothingSent();
    }

    public function test_case_without_stages_or_news_still_explains_what_happens(): void
    {
        $this->portal()
            ->assertOk()
            ->assertSee('Su abogado le informará cada avance.')
            ->assertSee('Aún no hay actuaciones')
            ->assertSee('Nada por ahora')
            ->assertDontSee('Etapas del proceso');
    }
}
