<?php

namespace Tests\Feature;

use App\Models\Firm;
use App\Models\Prospect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Prospeccion uno a uno: lista en Super Admin y plan diario para n8n.
 */
class ProspectingTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'token-n8n-de-prueba-suficientemente-largo';

    /** @var array<string, string> */
    private array $headers = ['Authorization' => 'Bearer '.self::TOKEN];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.n8n.api_token' => self::TOKEN]);
    }

    public function test_plan_lists_new_prospects_and_follow_ups_due_today(): void
    {
        $new = Prospect::factory()->create(['name' => 'Ana Torres']);
        Prospect::factory()->create(['next_follow_up_at' => today()->addDays(3)]);
        $due = Prospect::factory()->contacted(1, today()->toDateString())->create();
        Prospect::factory()->contacted(1, today()->addDay()->toDateString())->create();
        Prospect::factory()->contacted(Prospect::MAX_CONTACTS, today()->toDateString())->create();
        Prospect::factory()->create(['status' => 'respondio']);
        $institution = Prospect::factory()->institution('consultorio')->create();

        $this->getJson('/n8n/prospectos/plan')->assertUnauthorized();

        $response = $this->getJson('/n8n/prospectos/plan?nuevos=5', $this->headers)->assertOk();

        $this->assertEqualsCanonicalizing([$new->id, $institution->id], collect($response->json('nuevos'))->pluck('id')->all());
        $this->assertSame([$due->id], collect($response->json('seguimientos'))->pluck('id')->all());
        $this->assertSame('Ana', collect($response->json('nuevos'))->firstWhere('id', $new->id)['first_name']);
        $this->assertTrue(collect($response->json('nuevos'))->firstWhere('id', $institution->id)['is_institution']);
    }

    public function test_marking_as_contacted_schedules_follow_ups_until_the_limit(): void
    {
        $prospect = Prospect::factory()->create();

        $this->postJson("/n8n/prospectos/{$prospect->id}/contactado", ['dias' => 4], $this->headers)
            ->assertOk()
            ->assertJsonPath('status', 'contactado')
            ->assertJsonPath('contact_count', 1)
            ->assertJsonPath('next_follow_up_at', today()->addDays(4)->toDateString());

        $this->postJson("/n8n/prospectos/{$prospect->id}/contactado", [], $this->headers)->assertOk();
        $this->postJson("/n8n/prospectos/{$prospect->id}/contactado", [], $this->headers)
            ->assertJsonPath('contact_count', Prospect::MAX_CONTACTS)
            ->assertJsonPath('next_follow_up_at', null);
    }

    public function test_snooze_moves_the_contact_date(): void
    {
        $prospect = Prospect::factory()->create();

        $this->postJson("/n8n/prospectos/{$prospect->id}/posponer", ['dias' => 2], $this->headers)
            ->assertOk()
            ->assertJsonPath('next_follow_up_at', today()->addDays(2)->toDateString());

        $this->assertSame('por_contactar', $prospect->fresh()->status);
        $this->assertSame([], $this->getJson('/n8n/prospectos/plan', $this->headers)->json('nuevos'));
    }

    public function test_prospect_list_is_only_for_the_superadmin(): void
    {
        $firm = Firm::factory()->create();
        $superadmin = User::factory()->create(['firm_id' => $firm->id, 'role' => 'superadmin']);
        $admin = User::factory()->create(['firm_id' => $firm->id, 'role' => 'admin']);
        Prospect::factory()->create(['name' => 'Colegio de Abogados de Santander', 'type' => 'colegio']);

        $this->actingAs($superadmin)->get('/admin/prospects')
            ->assertOk()
            ->assertSee('Colegio de Abogados de Santander')
            ->assertSee('Prospectos y alianzas');

        $this->actingAs($admin)->get('/admin/prospects')->assertForbidden();
    }
}
