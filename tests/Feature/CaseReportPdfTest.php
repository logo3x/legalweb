<?php

namespace Tests\Feature;

use App\Models\CaseEvent;
use App\Models\Client;
use App\Models\Firm;
use App\Models\LegalCase;
use App\Models\Reminder;
use App\Models\TybaSyncLog;
use App\Models\User;
use App\Services\CaseReportPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CaseReportPdfTest extends TestCase
{
    use RefreshDatabase;

    private LegalCase $case;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-01 07:00:00');

        $firm = Firm::factory()->create(['name' => 'Bufete Ruiz']);
        $lawyer = User::factory()->create(['firm_id' => $firm->id, 'role' => 'admin', 'name' => 'Laura Ruiz', 'email' => 'laura@bufete.co']);
        $client = Client::factory()->create([
            'firm_id' => $firm->id,
            'user_id' => $lawyer->id,
            'first_name' => 'Pedro',
            'last_name' => 'Gómez',
            'document_type' => 'CC',
            'document_number' => '1098631735',
        ]);

        $this->case = LegalCase::factory()->create([
            'firm_id' => $firm->id,
            'user_id' => $lawyer->id,
            'client_id' => $client->id,
            'status' => 'en_progreso',
            'external_case_number' => '68081310300120240001800',
        ]);
    }

    public function test_report_shows_only_the_period_events_in_client_language(): void
    {
        CaseEvent::factory()->create(['legal_case_id' => $this->case->id, 'event_date' => '2026-11-18', 'event_type' => 'notificacion', 'title' => 'Fijación en estado']);
        CaseEvent::factory()->create(['legal_case_id' => $this->case->id, 'event_date' => '2026-10-02', 'title' => 'Actuación de octubre']);
        Reminder::factory()->create(['firm_id' => $this->case->firm_id, 'legal_case_id' => $this->case->id, 'due_date' => '2026-12-09', 'type' => 'vencimiento', 'priority' => 'alta', 'title' => 'Vence el traslado']);
        TybaSyncLog::create(['legal_case_id' => $this->case->id, 'status' => 'ok', 'nuevas_actuaciones' => 1, 'origen' => 'automatico']);

        $html = $this->renderReport();

        $this->assertStringContainsString('Informe mensual de su proceso', $html);
        $this->assertStringContainsString('Noviembre de 2026', $html);
        $this->assertStringContainsString('Fijación en estado', $html);
        $this->assertStringContainsString('Notificación', $html);
        $this->assertStringNotContainsString('Actuación de octubre', $html);
        $this->assertStringContainsString('Vence el traslado', $html);
        $this->assertStringContainsString('En curso', $html);
        $this->assertStringNotContainsString('en_progreso', $html);
        $this->assertStringContainsString('Laura Ruiz', $html);
    }

    public function test_report_without_events_explains_the_automatic_checks(): void
    {
        TybaSyncLog::create(['legal_case_id' => $this->case->id, 'status' => 'ok', 'nuevas_actuaciones' => 0, 'origen' => 'automatico']);
        TybaSyncLog::create(['legal_case_id' => $this->case->id, 'status' => 'ok', 'nuevas_actuaciones' => 0, 'origen' => 'automatico']);
        TybaSyncLog::query()->update(['created_at' => '2026-11-15 06:00:00']);

        $html = $this->renderReport();

        $this->assertStringContainsString('no hubo actuaciones nuevas', $html);
        $this->assertStringContainsString('Lo revisamos 2 veces en la Rama Judicial', $html);
    }

    public function test_report_only_shows_hearings_and_deadlines_to_the_client(): void
    {
        foreach (['audiencia' => 'Audiencia inicial', 'vencimiento' => 'Vence el traslado', 'tarea' => 'Cobrar honorarios', 'reunion' => 'Reunión interna del equipo'] as $type => $title) {
            Reminder::factory()->create([
                'firm_id' => $this->case->firm_id,
                'legal_case_id' => $this->case->id,
                'type' => $type,
                'title' => $title,
                'due_date' => '2026-12-15',
            ]);
        }

        $html = $this->renderReport();

        $this->assertStringContainsString('Audiencia inicial', $html);
        $this->assertStringContainsString('Vence el traslado', $html);
        $this->assertStringNotContainsString('Cobrar honorarios', $html);
        $this->assertStringNotContainsString('Reunión interna del equipo', $html);
    }

    public function test_report_masks_the_client_document_number(): void
    {
        $html = $this->renderReport();

        $this->assertStringContainsString('CC terminado en 1735', $html);
        $this->assertStringNotContainsString('1098631735', $html);
    }

    public function test_pdf_is_generated(): void
    {
        $output = app(CaseReportPdf::class)
            ->render($this->case, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30 23:59:59'), 'noviembre de 2026')
            ->output();

        $this->assertStringStartsWith('%PDF', $output);
    }

    private function renderReport(): string
    {
        $data = app(CaseReportPdf::class)->viewData(
            $this->case,
            Carbon::parse('2026-11-01'),
            Carbon::parse('2026-11-30 23:59:59'),
            'noviembre de 2026',
        );

        return view('reports.monthly-case-report', $data)->render();
    }
}
