<?php

namespace Tests\Feature;

use App\Filament\Resources\LegalCases\Pages\EditLegalCase;
use App\Filament\Resources\LegalCases\Pages\ListLegalCases;
use App\Models\CaseFlowProgress;
use App\Models\Client;
use App\Models\Firm;
use App\Models\FlowStep;
use App\Models\LegalCase;
use App\Models\User;
use App\Notifications\TermDeadlineNotification;
use App\Services\CasePendingSummary;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class CloseCaseTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        Carbon::setTestNow('2026-12-07 10:00:00');

        $firm = Firm::factory()->create();
        $this->admin = User::factory()->create(['firm_id' => $firm->id, 'role' => 'admin']);
    }

    private function makeCase(array $attributes = []): LegalCase
    {
        return LegalCase::factory()->create(array_merge([
            'firm_id' => $this->admin->firm_id,
            'user_id' => $this->admin->id,
            'client_id' => Client::factory()->create(['firm_id' => $this->admin->firm_id])->id,
            'status' => 'en_progreso',
            'closed_at' => null,
            'is_demo' => false,
        ], $attributes));
    }

    public function test_closing_a_case_from_the_form_fills_the_closing_date(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->admin);

        Livewire::test(EditLegalCase::class, ['record' => $case->getRouteKey()])
            ->fillForm(['status' => 'cerrado'])
            ->call('save')
            ->assertHasNoFormErrors();

        $case->refresh();
        $this->assertSame('cerrado', $case->status);
        $this->assertSame('2026-12-07', $case->closed_at->toDateString());
    }

    public function test_a_closing_date_chosen_by_the_lawyer_is_kept(): void
    {
        $case = $this->makeCase();

        $case->update(['status' => 'archivado', 'closed_at' => '2026-11-20']);

        $this->assertSame('2026-11-20', $case->fresh()->closed_at->toDateString());
    }

    public function test_reopening_a_case_clears_the_closing_date(): void
    {
        $case = $this->makeCase(['status' => 'cerrado', 'closed_at' => '2026-11-20']);

        $case->update(['status' => 'en_progreso']);

        $this->assertNull($case->fresh()->closed_at);
    }

    public function test_changing_between_active_statuses_does_not_touch_the_closing_date(): void
    {
        $case = $this->makeCase();

        $case->update(['status' => 'en_espera']);

        $this->assertNull($case->fresh()->closed_at);
    }

    public function test_closed_and_archived_cases_move_to_their_own_tab(): void
    {
        $open = $this->makeCase(['title' => 'Caso que sigue activo']);
        $closed = $this->makeCase(['title' => 'Caso ya cerrado', 'status' => 'cerrado']);
        $archived = $this->makeCase(['title' => 'Caso archivado', 'status' => 'archivado']);

        $this->actingAs($this->admin);

        Livewire::test(ListLegalCases::class, ['activeTab' => 'cerrados'])
            ->loadTable()
            ->assertCanSeeTableRecords([$closed, $archived])
            ->assertCanNotSeeTableRecords([$open]);

        Livewire::test(ListLegalCases::class, ['activeTab' => 'activos'])
            ->loadTable()
            ->assertCanSeeTableRecords([$open])
            ->assertCanNotSeeTableRecords([$closed, $archived]);
    }

    public function test_closed_cases_no_longer_send_term_notices(): void
    {
        Notification::fake();
        $open = $this->makeCase();
        $closed = $this->makeCase(['status' => 'cerrado']);
        $step = FlowStep::factory()->create(['days_limit' => 1, 'name' => 'Contestar demanda']);

        foreach ([$open, $closed] as $case) {
            CaseFlowProgress::create(['legal_case_id' => $case->id, 'flow_step_id' => $step->id, 'status' => 'en_progreso']);
        }

        $this->assertNotNull(app(CasePendingSummary::class)->nextDeadline($open));
        $this->assertNull(app(CasePendingSummary::class)->nextDeadline($closed));

        $this->artisan('app:check-deadlines')->assertSuccessful();

        Notification::assertSentToTimes($this->admin, TermDeadlineNotification::class, 1);
        Notification::assertSentTo($this->admin, TermDeadlineNotification::class, fn (TermDeadlineNotification $n): bool => $n->case->is($open));
    }

    public function test_a_closed_case_says_it_is_no_longer_consulted(): void
    {
        $case = $this->makeCase([
            'status' => 'archivado',
            'external_case_number' => '05001310501300000000102',
            'last_tyba_sync' => now()->subHours(6),
        ]);

        $this->actingAs($this->admin)
            ->get("/admin/legal-cases/{$case->id}")
            ->assertOk()
            ->assertSee('No se consulta: caso archivado')
            ->assertSee('Si lo reabre, volvemos a consultarlo.')
            ->assertSee('Fecha de cierre')
            ->assertDontSee('Última consulta exitosa');
    }
}
