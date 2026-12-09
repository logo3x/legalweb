<?php

namespace Tests\Feature;

use App\Models\Firm;
use App\Models\Prospect;
use App\Models\User;
use App\Services\ProspectCsvImporter;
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

    public function test_csv_import_creates_institutions_with_ally_codes_and_skips_duplicates(): void
    {
        Prospect::factory()->create(['name' => 'Ya existe', 'email' => 'repetido@colegio.org']);

        $csv = "\u{FEFF}tipo,nombre,ciudad,email,telefono,sitio_web,linkedin_url,persona_cargo,fuente,nota\n"
            ."colegio_abogados,Colegio de Abogados de Prueba,Medellín,INFO@colegio.org,604 000,https://colegio.org,,,https://colegio.org/contacto,\"Gremio grande, 800 miembros\"\n"
            ."consultorio_juridico,Universidad de Prueba,Cali,consultorio@u.edu.co,,https://u.edu.co,https://linkedin.com/school/u,Dirección del Consultorio Jurídico,https://u.edu.co/c,\n"
            ."facultad_derecho,Facultad Sin Correo,Bogotá,correo-malo,,https://f.edu.co,,,https://f.edu.co,\n"
            ."colegio_abogados,Colegio Repetido,Cali,repetido@colegio.org,,,,,,\n"
            ."otro,,Cali,,,,,,,\n";

        $result = $this->importCsv($csv);

        $this->assertSame(3, $result['created']);
        $this->assertSame(1, $result['skipped']);
        $this->assertCount(1, $result['errors']);

        $colegio = Prospect::where('name', 'Colegio de Abogados de Prueba')->firstOrFail();
        $this->assertSame('colegio', $colegio->type);
        $this->assertNull($colegio->organization);
        $this->assertSame('info@colegio.org', $colegio->email);
        $this->assertSame('correo', $colegio->channel);
        $this->assertSame('ALIADO-COLEGIO', $colegio->discount_code);
        $this->assertSame('por_contactar', $colegio->status);
        $this->assertStringContainsString('800 miembros', $colegio->notes);
        $this->assertStringContainsString('Fuente: https://colegio.org/contacto', $colegio->notes);

        $consultorio = Prospect::where('organization', 'Universidad de Prueba')->firstOrFail();
        $this->assertSame('Dirección del Consultorio Jurídico', $consultorio->name);
        $this->assertSame('ALIADO-CONSULTORIO', $consultorio->discount_code);
        $this->assertSame('https://linkedin.com/school/u', $consultorio->profile_url);

        $withoutEmail = Prospect::where('name', 'Facultad Sin Correo')->firstOrFail();
        $this->assertNull($withoutEmail->email);
        $this->assertSame('presencial', $withoutEmail->channel);
        $this->assertSame('ALIADO-POSGRADO', $withoutEmail->discount_code);

        // Importar el mismo archivo otra vez no duplica nada.
        $again = $this->importCsv($csv);
        $this->assertSame(0, $again['created']);
        $this->assertSame(4, $again['skipped']);
    }

    /**
     * @return array{created: int, skipped: int, errors: list<string>}
     */
    private function importCsv(string $csv): array
    {
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, $csv);

        try {
            return app(ProspectCsvImporter::class)->import($path);
        } finally {
            unlink($path);
        }
    }
}
