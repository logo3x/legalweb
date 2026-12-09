<?php

namespace Tests\Feature;

use App\Filament\Pages\BuscarProcesosTyba;
use App\Filament\Resources\LegalCases\LegalCaseResource;
use App\Filament\Resources\LegalCases\Pages\ViewLegalCase;
use App\Filament\Resources\LegalCases\RelationManagers\FlowProgressRelationManager;
use App\Models\CaseFlow;
use App\Models\CasePermission;
use App\Models\CaseType;
use App\Models\Client;
use App\Models\Firm;
use App\Models\FlowStep;
use App\Models\LegalCase;
use App\Models\User;
use App\Services\CaseFlowAssigner;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Un caso sin etapas (por ejemplo, importado de la Rama) recibe su flujo procesal desde la
 * pestana Etapas; y en Buscar procesos los ya importados llevan a su caso.
 */
class CaseFlowAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private Firm $firm;

    private User $admin;

    private LegalCase $case;

    private CaseFlow $sumario;

    private CaseFlow $verbalCivil;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->firm = Firm::factory()->create();
        $this->admin = User::factory()->create(['firm_id' => $this->firm->id, 'role' => 'admin']);

        $civil = CaseType::factory()->create(['name' => 'Civil']);
        $this->verbalCivil = $this->flowWithSteps($civil, 'Proceso Verbal Civil', 3);
        $this->sumario = $this->flowWithSteps($civil, 'Proceso Verbal Sumario', 4);
        $this->flowWithSteps($civil, 'Proceso Ejecutivo', 2);

        $client = Client::factory()->create(['firm_id' => $this->firm->id, 'user_id' => $this->admin->id]);
        $this->case = LegalCase::factory()->create([
            'firm_id' => $this->firm->id,
            'user_id' => $this->admin->id,
            'client_id' => $client->id,
            'case_type_id' => $civil->id,
            'case_flow_id' => null,
            'external_case_number' => '68081400300120260062800',
            'tyba_data' => ['clase_proceso' => 'VERBALES SUMARIOS'],
        ]);

        $this->actingAs($this->admin);
    }

    private function flowWithSteps(CaseType $type, string $name, int $steps): CaseFlow
    {
        $flow = CaseFlow::factory()->create(['case_type_id' => $type->id, 'name' => $name]);

        foreach (range(1, $steps) as $order) {
            FlowStep::factory()->create(['case_flow_id' => $flow->id, 'name' => "{$name} paso {$order}", 'order' => $order, 'days_limit' => 10]);
        }

        return $flow;
    }

    private function etapas()
    {
        return Livewire::test(FlowProgressRelationManager::class, [
            'ownerRecord' => $this->case,
            'pageClass' => ViewLegalCase::class,
        ]);
    }

    public function test_suggests_the_flow_matching_the_rama_process_class(): void
    {
        $assigner = app(CaseFlowAssigner::class);

        $this->assertTrue($assigner->suggestFor($this->case)->is($this->sumario));

        $this->case->tyba_data = ['clase_proceso' => 'EJECUTIVO'];
        $this->assertSame('Proceso Ejecutivo', $assigner->suggestFor($this->case)?->name);

        $this->case->tyba_data = ['clase_proceso' => 'ACCION DE TUTELA'];
        $this->assertNull($assigner->suggestFor($this->case), 'Sin flujo parecido no sugiere nada.');
    }

    public function test_case_without_steps_offers_to_assign_a_flow_prefilled_with_the_suggestion(): void
    {
        $this->etapas()
            ->assertTableActionVisible('assignFlowEmpty')
            ->assertTableActionHidden('assignFlow')
            ->mountTableAction('assignFlowEmpty')
            ->assertTableActionDataSet(['case_flow_id' => $this->sumario->id]);
    }

    public function test_assigning_a_flow_creates_its_steps_and_marks_earlier_ones_done(): void
    {
        $third = $this->sumario->steps()->where('order', 3)->sole();

        $this->etapas()
            ->callTableAction('assignFlowEmpty', data: ['case_flow_id' => $this->sumario->id, 'current_step_id' => $third->id])
            ->assertHasNoTableActionErrors()
            ->assertNotified('Etapas asignadas');

        $this->case->refresh();
        $this->assertSame($this->sumario->id, $this->case->case_flow_id);

        $statuses = $this->case->flowProgress()->with('flowStep')->get()
            ->sortBy('flowStep.order')->pluck('status')->values()->all();
        $this->assertSame(['completado', 'completado', 'pendiente', 'pendiente'], $statuses);
    }

    public function test_changing_the_flow_replaces_the_previous_steps(): void
    {
        app(CaseFlowAssigner::class)->apply($this->case, $this->verbalCivil);

        $this->etapas()
            ->assertTableActionVisible('assignFlow')
            ->callTableAction('assignFlow', data: ['case_flow_id' => $this->sumario->id])
            ->assertHasNoTableActionErrors();

        $this->assertSame(4, $this->case->flowProgress()->count());
        $this->assertSame(4, $this->case->flowProgress()->where('status', 'pendiente')->count());
    }

    public function test_collaborator_without_manage_permission_cannot_assign_a_flow(): void
    {
        $collaborator = User::factory()->create(['firm_id' => $this->firm->id, 'role' => 'abogado']);
        CasePermission::create(['user_id' => $collaborator->id, 'legal_case_id' => $this->case->id, 'permissions' => ['case.view', 'flow.view'], 'assigned_by' => $this->admin->id]);
        $this->actingAs($collaborator);

        $this->etapas()->assertTableActionHidden('assignFlowEmpty');
    }

    public function test_search_result_already_imported_links_to_its_case(): void
    {
        $component = Livewire::test(BuscarProcesosTyba::class)
            ->set('hasSearched', true)
            ->set('procesos', [['radicado' => '68081400300120260062800', 'despacho' => 'JUZGADO 001 CIVIL MUNICIPAL DE BARRANCABERMEJA', 'fuente' => 'rama']]);

        $component->set('existingRadicados', ['68081400300120260062800'])
            ->set('existingCaseIds', ['68081400300120260062800' => $this->case->id])
            ->assertSee('Ver caso')
            ->assertSee(LegalCaseResource::getUrl('view', ['record' => $this->case->id]), false);
    }
}
