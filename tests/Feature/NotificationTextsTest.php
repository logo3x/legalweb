<?php

namespace Tests\Feature;

use App\Models\CaseFlowProgress;
use App\Models\Client;
use App\Models\Firm;
use App\Models\FlowStep;
use App\Models\LegalCase;
use App\Models\Reminder;
use App\Models\User;
use App\Notifications\ReminderDueNotification;
use App\Notifications\TermDeadlineNotification;
use App\Notifications\TybaSyncNotification;
use App\Services\CaseSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Los avisos de la campana deben decir de qué caso se trata y usar plurales correctos.
 */
class NotificationTextsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private LegalCase $case;

    protected function setUp(): void
    {
        parent::setUp();

        $firm = Firm::factory()->create();
        $this->admin = User::factory()->create(['firm_id' => $firm->id, 'role' => 'admin']);
        $client = Client::factory()->create(['firm_id' => $firm->id, 'user_id' => $this->admin->id]);
        $this->case = LegalCase::factory()->create([
            'firm_id' => $firm->id,
            'user_id' => $this->admin->id,
            'client_id' => $client->id,
            'case_number' => 'LW-0101-2026',
            'title' => 'Demanda laboral - Ana Ruiz vs Textiles S.A.',
            'judicial_source' => 'rama',
        ]);
    }

    public function test_new_actuacion_notice_names_the_case_and_uses_singular(): void
    {
        $data = (new TybaSyncNotification($this->case, 1))->toDatabase($this->admin);

        $this->assertSame('1 actuación nueva', $data['title']);
        $this->assertSame('Caso LW-0101-2026 · Demanda laboral - Ana Ruiz vs Textiles S.A. Novedades en la Rama Judicial.', $data['body']);
    }

    public function test_new_actuaciones_notice_uses_plural(): void
    {
        $data = (new TybaSyncNotification($this->case, 3))->toDatabase($this->admin);

        $this->assertSame('3 actuaciones nuevas', $data['title']);
        $this->assertStringNotContainsString('(s)', $data['title']);
    }

    public function test_field_change_notice_uses_correct_plural(): void
    {
        $one = (new TybaSyncNotification($this->case, 0, ['campos' => [['campo' => 'Despacho', 'antes' => 'A', 'despues' => 'B']]]))->toDatabase($this->admin);
        $this->assertSame('1 dato del proceso cambió', $one['title']);

        $this->assertSame('2 datos del proceso cambiaron', CaseSyncService::changedFieldsText(2));
    }

    public function test_samai_notice_names_samai(): void
    {
        $this->case->update(['judicial_source' => 'samai']);

        $data = (new TybaSyncNotification($this->case->fresh(), 1))->toDatabase($this->admin);

        $this->assertStringEndsWith('Novedades en SAMAI.', $data['body']);
    }

    public function test_reminder_notice_names_the_case(): void
    {
        $reminder = Reminder::factory()->create([
            'firm_id' => $this->case->firm_id,
            'user_id' => $this->admin->id,
            'legal_case_id' => $this->case->id,
            'title' => 'Audiencia inicial',
            'due_date' => '2026-12-11 17:00:00',
        ]);

        $data = (new ReminderDueNotification($reminder))->toDatabase($this->admin);

        $this->assertSame('Caso LW-0101-2026 · Vence el 11/12/2026 a las 17:00', $data['body']);
        $this->assertSame('Ver caso', $data['actions'][0]['label']);
    }

    public function test_reminder_without_case_links_to_reminders(): void
    {
        $reminder = Reminder::factory()->create([
            'firm_id' => $this->case->firm_id,
            'user_id' => $this->admin->id,
            'legal_case_id' => null,
            'due_date' => '2026-12-11 17:00:00',
        ]);

        $data = (new ReminderDueNotification($reminder))->toDatabase($this->admin);

        $this->assertSame('Vence el 11/12/2026 a las 17:00', $data['body']);
        $this->assertSame('Ver recordatorios', $data['actions'][0]['label']);
    }

    public function test_deadline_notice_names_the_case(): void
    {
        $step = FlowStep::factory()->create(['name' => 'Contestación de la demanda']);
        $progress = CaseFlowProgress::factory()->create(['legal_case_id' => $this->case->id, 'flow_step_id' => $step->id]);

        $data = (new TermDeadlineNotification($this->case, $progress, 2))->toDatabase($this->admin);

        $this->assertSame('Término procesal: vence en 2 días hábiles', $data['title']);
        $this->assertSame('Caso LW-0101-2026 · Contestación de la demanda', $data['body']);
    }
}
