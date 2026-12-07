<?php

namespace Tests\Feature;

use App\Models\CaseEvent;
use App\Models\Firm;
use App\Models\LegalCase;
use App\Models\User;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_computes_the_average_duration_and_monthly_activity(): void
    {
        Carbon::setTestNow('2026-11-20 10:00:00');

        $firm = Firm::factory()->create();

        LegalCase::factory()->create([
            'firm_id' => $firm->id, 'status' => 'cerrado',
            'started_at' => '2026-01-01', 'closed_at' => '2026-03-02',
        ]);
        LegalCase::factory()->create([
            'firm_id' => $firm->id, 'status' => 'cerrado',
            'started_at' => '2026-01-01', 'closed_at' => '2026-01-21',
        ]);
        $open = LegalCase::factory()->create(['firm_id' => $firm->id, 'status' => 'abierto']);

        foreach (['2026-10-03', '2026-10-15', '2026-11-02', '2026-01-10'] as $date) {
            CaseEvent::factory()->create(['legal_case_id' => $open->id, 'event_date' => $date]);
        }

        $otherCase = LegalCase::factory()->create(['firm_id' => Firm::factory()->create()->id]);
        CaseEvent::factory()->create(['legal_case_id' => $otherCase->id, 'event_date' => '2026-11-05']);

        $data = app(ReportService::class)->getFirmReport($firm);

        $this->assertSame(3, $data['total_cases']);
        $this->assertSame(2, $data['closed_cases']);
        $this->assertSame(40, $data['avg_days_per_case']);
        $this->assertSame(['2026-10' => 2, '2026-11' => 1], $data['monthly_activity']);
        $this->assertSame(1, $data['recent_events']);
        $this->assertSame(['abierto', 'cerrado'], array_keys($data['cases_by_status']));
    }

    public function test_priorities_are_listed_from_most_to_least_urgent(): void
    {
        $firm = Firm::factory()->create();

        foreach (['baja', 'urgente', 'media', 'alta'] as $priority) {
            LegalCase::factory()->create(['firm_id' => $firm->id, 'priority' => $priority]);
        }

        $data = app(ReportService::class)->getFirmReport($firm);

        $this->assertSame(['urgente', 'alta', 'media', 'baja'], array_keys($data['cases_by_priority']));
    }

    public function test_firm_without_closed_cases_has_zero_average(): void
    {
        $firm = Firm::factory()->create();
        LegalCase::factory()->create(['firm_id' => $firm->id, 'status' => 'abierto']);

        $data = app(ReportService::class)->getFirmReport($firm);

        $this->assertSame(0, $data['avg_days_per_case']);
        $this->assertSame([], $data['monthly_activity']);
    }

    public function test_reports_page_renders_for_admins_with_spanish_months(): void
    {
        Carbon::setTestNow('2026-11-20 10:00:00');

        $firm = Firm::factory()->create();
        $admin = User::factory()->create(['firm_id' => $firm->id, 'role' => 'admin']);
        $case = LegalCase::factory()->create(['firm_id' => $firm->id, 'user_id' => $admin->id, 'status' => 'abierto']);
        CaseEvent::factory()->create(['legal_case_id' => $case->id, 'event_date' => '2026-10-03', 'title' => 'Auto admite demanda']);

        $this->actingAs($admin)
            ->get('/admin/reports')
            ->assertOk()
            ->assertSee('Total de casos')
            ->assertSee('Octubre 2026')
            ->assertSee('1 actuación')
            ->assertSee('Analítica de despachos');
    }

    public function test_reports_page_is_forbidden_for_collaborators(): void
    {
        $firm = Firm::factory()->create();
        $collaborator = User::factory()->create(['firm_id' => $firm->id, 'role' => 'abogado']);

        $this->actingAs($collaborator)
            ->get('/admin/reports')
            ->assertForbidden();
    }
}
