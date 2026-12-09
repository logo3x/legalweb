<?php

namespace Tests\Feature;

use App\Filament\Resources\LegalCases\Pages\CreateLegalCase;
use App\Models\CaseFlow;
use App\Models\CaseType;
use App\Models\Client;
use App\Models\Firm;
use App\Models\FlowStep;
use App\Models\LegalCase;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ManualCaseCreationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $firm = Firm::factory()->create();
        $this->admin = User::factory()->create(['firm_id' => $firm->id, 'role' => 'admin']);
    }

    public function test_creating_a_case_by_hand_with_a_flow_creates_its_stages(): void
    {
        $type = CaseType::factory()->create(['name' => 'Laboral']);
        $flow = CaseFlow::factory()->create(['case_type_id' => $type->id, 'is_active' => true]);
        FlowStep::factory()->count(3)->sequence(fn ($sequence) => ['order' => $sequence->index + 1])->create(['case_flow_id' => $flow->id]);
        $client = Client::factory()->create(['firm_id' => $this->admin->firm_id]);

        $this->actingAs($this->admin);

        Livewire::test(CreateLegalCase::class)
            ->fillForm([
                'title' => 'Demanda laboral contra Empresa Demo',
                'case_type_id' => $type->id,
                'case_flow_id' => $flow->id,
                'client_id' => $client->id,
                'user_id' => $this->admin->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $case = LegalCase::where('title', 'Demanda laboral contra Empresa Demo')->firstOrFail();

        $this->assertSame($this->admin->firm_id, $case->firm_id);
        $this->assertSame('abierto', $case->status);
        $this->assertMatchesRegularExpression('/^LW-\d{4}-\d{4}$/', $case->case_number);
        $this->assertSame(3, $case->flowProgress()->count());
    }

    public function test_case_form_help_texts_are_written_in_proper_spanish(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/legal-cases/create')
            ->assertOk()
            ->assertSee('Crear caso')
            ->assertSee('Elija un flujo (opcional)')
            ->assertSee('Categoría del proceso')
            ->assertSee('Déjelo vacío si aún no se ha radicado.')
            ->assertDontSee('Configuracion &gt; Flujos de Proceso', false);
    }
}
