<?php

namespace Tests\Feature;

use App\Filament\Resources\Reminders\Pages\ListReminders;
use App\Models\CaseFlowProgress;
use App\Models\CasePermission;
use App\Models\Client;
use App\Models\Firm;
use App\Models\FlowStep;
use App\Models\LegalCase;
use App\Models\Reminder;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CalendarFeedTest extends TestCase
{
    use RefreshDatabase;

    private Firm $firm;

    private User $admin;

    private LegalCase $case;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->travelTo(now()->setDate(2026, 11, 23)->setTime(9, 0));

        $this->firm = Firm::factory()->create(['name' => 'Bufete Ruiz']);
        $this->admin = User::factory()->create(['firm_id' => $this->firm->id, 'role' => 'admin']);
        $this->case = $this->makeCase('LW-0001-2026');
    }

    public function test_feed_lists_stage_terms_and_pending_reminders(): void
    {
        CaseFlowProgress::factory()->create([
            'legal_case_id' => $this->case->id,
            'flow_step_id' => FlowStep::factory()->create(['name' => 'Contestación de la demanda', 'days_limit' => 10])->id,
            'status' => 'en_progreso',
            'started_at' => now(),
        ]);
        $this->reminder('Audiencia inicial', 'audiencia', now()->addDays(5)->setTime(9, 30));
        $this->reminder('Ya hecha', 'tarea', now()->addDays(2), ['is_completed' => true]);

        $response = $this->get($this->admin->calendarFeedUrl());

        $response->assertOk();
        $this->assertStringStartsWith('text/calendar', $response->headers->get('Content-Type'));

        $ics = $response->getContent();
        $this->assertStringStartsWith("BEGIN:VCALENDAR\r\n", $ics);
        $this->assertStringContainsString('X-WR-CALNAME:LegalWeb · Bufete Ruiz', $ics);
        $this->assertStringContainsString('SUMMARY:Vence término: Contestación de la demanda (LW-0001-2026)', $ics);
        $this->assertStringContainsString('SUMMARY:Audiencia: Audiencia inicial (LW-0001-2026)', $ics);
        $this->assertStringContainsString('DTSTART:20261128T143000Z', $ics);
        $this->assertStringNotContainsString('Ya hecha', $ics);
    }

    public function test_text_is_escaped_and_long_lines_are_folded(): void
    {
        $this->reminder('Revisar pruebas, testigos; peritos', 'tarea', now()->addDay()->startOfDay(), [
            'description' => str_repeat('Descripción larga del recordatorio ', 6),
        ]);

        $ics = $this->get($this->admin->calendarFeedUrl())->getContent();

        $this->assertStringContainsString('Revisar pruebas\, testigos\; peritos', $ics);
        $this->assertStringContainsString('DTSTART;VALUE=DATE:20261124', $ics);

        foreach (explode("\r\n", $ics) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line));
        }
    }

    public function test_collaborator_only_sees_reminders_of_assigned_cases(): void
    {
        $otherCase = $this->makeCase('LW-0002-2026');
        $collaborator = User::factory()->create(['firm_id' => $this->firm->id, 'role' => 'colaborador']);
        CasePermission::create(['user_id' => $collaborator->id, 'legal_case_id' => $this->case->id, 'permissions' => ['case.view', 'flow.view'], 'assigned_by' => $this->admin->id]);

        $this->reminder('Audiencia permitida', 'audiencia', now()->addDays(3), ['user_id' => $this->admin->id]);
        $this->reminder('Audiencia ajena', 'audiencia', now()->addDays(3), ['legal_case_id' => $otherCase->id]);

        $ics = $this->get($collaborator->calendarFeedUrl())->getContent();

        $this->assertStringContainsString('Audiencia permitida', $ics);
        $this->assertStringNotContainsString('Audiencia ajena', $ics);
    }

    public function test_unknown_token_paused_user_and_old_link_get_not_found(): void
    {
        $this->get('/calendario/'.str_repeat('a', 48).'.ics')->assertNotFound();

        $oldUrl = $this->admin->calendarFeedUrl();
        $this->admin->regenerateCalendarToken();
        $this->get($oldUrl)->assertNotFound();
        $this->get($this->admin->calendarFeedUrl())->assertOk();

        $this->admin->forceFill(['access_paused_at' => now()])->save();
        $this->get($this->admin->calendarFeedUrl())->assertNotFound();
    }

    public function test_feed_does_not_leave_a_session_open(): void
    {
        $this->get($this->admin->calendarFeedUrl())->assertOk();

        $this->get('/admin')->assertRedirect();
    }

    public function test_agenda_offers_the_calendar_and_can_change_the_link(): void
    {
        $this->actingAs($this->admin);
        $oldUrl = $this->admin->calendarFeedUrl();

        Livewire::test(ListReminders::class)
            ->assertActionVisible('calendar_feed')
            ->callAction(['calendar_feed', 'regenerate_calendar_link']);

        $this->assertNotSame($oldUrl, $this->admin->fresh()->calendarFeedUrl());
    }

    public function test_modal_explains_how_to_add_the_link(): void
    {
        $url = $this->admin->calendarFeedUrl();
        $html = view('filament.modals.calendar-feed', ['url' => $url])->render();

        $this->assertStringContainsString($url, $html);
        $this->assertStringContainsString('Agregar a Google Calendar', $html);
        $this->assertStringContainsString(rawurlencode(str_replace(['https://', 'http://'], 'webcal://', $url)), $html);
        $this->assertStringContainsString('Cambiar enlace', $html);
    }

    private function makeCase(string $number): LegalCase
    {
        return LegalCase::factory()->create([
            'firm_id' => $this->firm->id,
            'user_id' => $this->admin->id,
            'client_id' => Client::factory()->create(['firm_id' => $this->firm->id, 'user_id' => $this->admin->id])->id,
            'is_demo' => false,
            'status' => 'en_progreso',
            'case_number' => $number,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function reminder(string $title, string $type, mixed $dueDate, array $attributes = []): Reminder
    {
        return Reminder::factory()->create(array_merge([
            'firm_id' => $this->firm->id,
            'user_id' => $this->admin->id,
            'legal_case_id' => $this->case->id,
            'title' => $title,
            'type' => $type,
            'due_date' => $dueDate,
            'is_completed' => false,
        ], $attributes));
    }
}
