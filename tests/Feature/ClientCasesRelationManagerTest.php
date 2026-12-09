<?php

namespace Tests\Feature;

use App\Filament\Resources\Clients\Pages\EditClient;
use App\Filament\Resources\Clients\RelationManagers\LegalCasesRelationManager;
use App\Models\CasePermission;
use App\Models\Client;
use App\Models\Firm;
use App\Models\LegalCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientCasesRelationManagerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $firm = Firm::factory()->create();
        $this->admin = User::factory()->create(['firm_id' => $firm->id, 'role' => 'admin']);
        $this->client = Client::factory()->create(['firm_id' => $firm->id, 'user_id' => $this->admin->id]);
    }

    public function test_admin_sees_every_case_of_the_client_with_readable_court(): void
    {
        $first = LegalCase::factory()->create([
            'firm_id' => $this->admin->firm_id, 'client_id' => $this->client->id,
            'court' => 'JUZGADO 005 CIVIL DEL CIRCUITO DE BOGOTA',
        ]);
        $second = LegalCase::factory()->create(['firm_id' => $this->admin->firm_id, 'client_id' => $this->client->id]);
        $otherClientCase = LegalCase::factory()->create(['firm_id' => $this->admin->firm_id]);

        $this->actingAs($this->admin);

        Livewire::test(LegalCasesRelationManager::class, ['ownerRecord' => $this->client, 'pageClass' => EditClient::class])
            ->assertCanSeeTableRecords([$first, $second])
            ->assertCanNotSeeTableRecords([$otherClientCase])
            ->assertSee('Juzgado 005 Civil del Circuito de Bogota');
    }

    public function test_collaborator_only_sees_assigned_cases_of_the_client(): void
    {
        $collaborator = User::factory()->create(['firm_id' => $this->admin->firm_id, 'role' => 'abogado']);
        $assigned = LegalCase::factory()->create(['firm_id' => $this->admin->firm_id, 'client_id' => $this->client->id]);
        $notAssigned = LegalCase::factory()->create(['firm_id' => $this->admin->firm_id, 'client_id' => $this->client->id]);
        CasePermission::create(['user_id' => $collaborator->id, 'legal_case_id' => $assigned->id, 'permissions' => ['case.view'], 'assigned_by' => $this->admin->id]);

        $this->actingAs($collaborator);

        Livewire::test(LegalCasesRelationManager::class, ['ownerRecord' => $this->client, 'pageClass' => EditClient::class])
            ->assertCanSeeTableRecords([$assigned])
            ->assertCanNotSeeTableRecords([$notAssigned]);
    }

    public function test_client_list_flags_clients_without_email(): void
    {
        Client::factory()->create(['firm_id' => $this->admin->firm_id, 'user_id' => $this->admin->id, 'email' => null]);

        $this->actingAs($this->admin)
            ->get('/admin/clients')
            ->assertOk()
            ->assertSee('Crear cliente')
            ->assertSee('Sin correo')
            ->assertSee('Agregue el correo para poder avisarle de sus actuaciones.');
    }

    public function test_create_page_title_is_in_sentence_case(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/clients/create')
            ->assertOk()
            ->assertSee('Crear cliente')
            ->assertSee('Si lo deja vacío, el cliente queda a su cargo.');
    }

    public function test_client_edit_page_shows_the_cases_section(): void
    {
        $this->actingAs($this->admin)
            ->get("/admin/clients/{$this->client->id}/edit")
            ->assertOk()
            ->assertSee('Casos');
    }
}
