<?php

namespace Tests\Feature;

use App\Models\Firm;
use App\Models\User;
use App\Services\TybaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Los documentos de la Rama se descargan a traves de LegalWeb: si la Rama no los entrega,
 * el abogado ve una explicacion en lugar del JSON de error.
 */
class RamaDocumentDownloadTest extends TestCase
{
    use RefreshDatabase;

    private const RAMA = 'https://consultaprocesos.ramajudicial.gov.co:448/api/v2/Descarga/Documento/';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $firm = Firm::factory()->create();
        $this->user = User::factory()->create(['firm_id' => $firm->id, 'role' => 'admin']);
    }

    public function test_available_document_is_passed_through_to_the_lawyer(): void
    {
        Http::fake([self::RAMA.'4032293321' => Http::response('%PDF-1.4 contenido', 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="11AUTODECIDE.pdf"',
        ])]);

        $this->actingAs($this->user)
            ->get(route('rama.document', ['documentId' => '4032293321']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="11AUTODECIDE.pdf"');
    }

    public function test_missing_document_shows_an_explanation_instead_of_the_rama_json(): void
    {
        Http::fake([self::RAMA.'4032293321' => Http::response([
            'StatusCode' => 404,
            'Message' => 'El archivo: "11AUTODECIDE.pdf", no pudo ser descargado en este momento, o no existe.',
        ], 404)]);

        $this->actingAs($this->user)
            ->get(route('rama.document', ['documentId' => '4032293321']))
            ->assertOk()
            ->assertSee('La Rama Judicial no entregó este documento')
            ->assertSee('no pudo ser descargado en este momento')
            ->assertSee('Abrir la consulta de la Rama');
    }

    public function test_requires_login_and_a_numeric_id(): void
    {
        $this->get('/rama/documento/4032293321')->assertRedirect();
        $this->actingAs($this->user)->get('/rama/documento/abc')->assertNotFound();
    }

    public function test_saved_rama_links_open_through_legalweb_and_other_links_stay_the_same(): void
    {
        $this->assertSame(route('rama.document', ['documentId' => '4032293321']), TybaService::userFacingDocumentUrl(self::RAMA.'4032293321'));
        $this->assertSame('https://drive.google.com/file/d/abc', TybaService::userFacingDocumentUrl('https://drive.google.com/file/d/abc'));
        $this->assertNull(TybaService::userFacingDocumentUrl(null));
    }
}
