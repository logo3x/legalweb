<?php

namespace Tests\Feature;

use App\Filament\Resources\CaseFlows\CaseFlowResource;
use App\Filament\Resources\CaseTypes\CaseTypeResource;
use App\Models\CaseFlow;
use App\Models\CaseType;
use App\Models\Firm;
use App\Models\FlowStep;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cualquier abogado puede ver cada tipo de proceso con sus flujos y cada flujo paso a paso;
 * editarlos es solo del superadmin, porque son compartidos por todas las firmas.
 */
class CaseFlowCatalogViewTest extends TestCase
{
    use RefreshDatabase;

    private CaseType $type;

    private CaseFlow $flow;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->type = CaseType::factory()->create(['name' => 'Civil']);
        $this->flow = CaseFlow::factory()->create(['case_type_id' => $this->type->id, 'name' => 'Proceso Verbal Sumario']);
        FlowStep::factory()->create(['case_flow_id' => $this->flow->id, 'name' => 'Presentación de la demanda', 'order' => 1, 'days_limit' => null]);
        FlowStep::factory()->create(['case_flow_id' => $this->flow->id, 'name' => 'Contestación de la demanda', 'order' => 2, 'days_limit' => 10, 'is_required' => false]);
    }

    private function lawyer(): User
    {
        return User::factory()->create(['firm_id' => Firm::factory()->create()->id, 'role' => 'admin']);
    }

    public function test_lawyer_sees_the_flows_of_a_process_type(): void
    {
        $this->actingAs($this->lawyer())
            ->get(CaseTypeResource::getUrl('view', ['record' => $this->type]))
            ->assertOk()
            ->assertSee('Proceso Verbal Sumario')
            ->assertSee('2 pasos')
            ->assertSee(CaseFlowResource::getUrl('view', ['record' => $this->flow]), false);
    }

    public function test_lawyer_sees_a_flow_step_by_step_but_cannot_edit_it(): void
    {
        $lawyer = $this->lawyer();

        $this->actingAs($lawyer)
            ->get(CaseFlowResource::getUrl('view', ['record' => $this->flow]))
            ->assertOk()
            ->assertSeeInOrder(['Presentación de la demanda', 'Sin plazo fijo', 'Contestación de la demanda', 'Opcional', 'Plazo: 10 días hábiles']);

        $this->actingAs($lawyer)->get(CaseFlowResource::getUrl('edit', ['record' => $this->flow]))->assertForbidden();
        $this->actingAs($lawyer)->get(CaseTypeResource::getUrl('edit', ['record' => $this->type]))->assertForbidden();
    }

    public function test_lawyer_can_open_the_process_type_and_flow_lists(): void
    {
        $lawyer = $this->lawyer();

        $this->actingAs($lawyer)
            ->get(CaseFlowResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Proceso Verbal Sumario')
            ->assertSee('Ver pasos')
            ->assertSee('Flujos de proceso')
            ->assertDontSee('Flujos De Proceso')
            ->assertSee('LegalWeb los mantiene al día y son los mismos para todas las firmas.')
            ->assertDontSee('completamente editables');

        $this->actingAs($lawyer)
            ->get(CaseTypeResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Civil')
            ->assertSee('Ver flujos')
            ->assertSee('Tipos de proceso')
            ->assertDontSee('Tipos De Proceso');
    }

    public function test_superadmin_can_edit_flows(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($superadmin)->get(CaseFlowResource::getUrl('edit', ['record' => $this->flow]))->assertOk();
        $this->actingAs($superadmin)->get(CaseTypeResource::getUrl('view', ['record' => $this->type]))->assertOk();
    }
}
