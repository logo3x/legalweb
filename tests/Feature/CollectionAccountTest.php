<?php

namespace Tests\Feature;

use App\Filament\Resources\LegalCases\Pages\ViewLegalCase;
use App\Filament\Resources\LegalCases\RelationManagers\CollectionAccountsRelationManager;
use App\Models\BillingEntry;
use App\Models\CasePermission;
use App\Models\Client;
use App\Models\CollectionAccount;
use App\Models\Firm;
use App\Models\LegalCase;
use App\Models\User;
use App\Services\CollectionAccountService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class CollectionAccountTest extends TestCase
{
    use RefreshDatabase;

    private Firm $firm;

    private User $admin;

    private LegalCase $case;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

        $this->firm = Firm::factory()->create([
            'name' => 'Bufete Ruiz',
            'legal_name' => 'Ruiz Abogados S.A.S.',
            'nit' => '900123456-7',
            'city' => 'Bucaramanga',
            'bank_name' => 'Bancolombia',
            'bank_account_type' => 'ahorros',
            'bank_account_number' => '123-456789-01',
            'billing_notes' => 'No responsable de IVA.',
        ]);
        $this->admin = User::factory()->create(['firm_id' => $this->firm->id, 'role' => 'admin', 'name' => 'Laura Ruiz']);
        $this->case = $this->makeCase('LW-0001-2026');
    }

    public function test_issuing_includes_only_pending_billable_entries_and_numbers_per_firm(): void
    {
        $first = $this->entry(['description' => 'Contestación de la demanda', 'amount' => 800000]);
        $second = $this->entry(['description' => 'Copias auténticas', 'type' => 'gasto', 'amount' => 45000]);
        $this->entry(['description' => 'No facturable', 'is_billable' => false]);
        $this->entry(['description' => 'Ya cobrado', 'is_billed' => true]);

        $service = app(CollectionAccountService::class);
        $this->assertSame([$first->id, $second->id], $service->pendingEntries($this->case)->pluck('id')->all());

        $account = $service->issue($this->case, $this->admin, [$first->id, $second->id], now(), now()->addDays(15), 'Honorarios');

        $this->assertSame(1, $account->number);
        $this->assertSame('0001', $account->formattedNumber());
        $this->assertEquals(845000, (float) $account->total);
        $this->assertSame('Ruiz Abogados S.A.S.', $account->issuer['name']);
        $this->assertSame('NIT 900123456-7', $account->issuer['document']);
        $this->assertCount(2, $account->lines);
        $this->assertSame($account->id, $first->fresh()->collection_account_id);
        $this->assertTrue($service->pendingEntries($this->case)->isEmpty());

        $otherCase = $this->makeCase('LW-0002-2026');
        $third = $this->entry(['amount' => 100000], $otherCase);
        $this->assertSame(2, $service->issue($otherCase, $this->admin, [$third->id], now(), null, 'Honorarios')->number);

        $otherFirm = Firm::factory()->create();
        $otherLawyer = User::factory()->create(['firm_id' => $otherFirm->id, 'role' => 'admin']);
        $foreignCase = LegalCase::factory()->create(['firm_id' => $otherFirm->id, 'user_id' => $otherLawyer->id, 'client_id' => Client::factory()->create(['firm_id' => $otherFirm->id, 'user_id' => $otherLawyer->id])->id]);
        $foreign = $this->entry(['amount' => 100000, 'user_id' => $otherLawyer->id], $foreignCase);
        $this->assertSame(1, $service->issue($foreignCase, $otherLawyer, [$foreign->id], now(), null, 'Honorarios')->number);
    }

    public function test_entries_from_another_case_or_already_included_are_ignored(): void
    {
        $otherCase = $this->makeCase('LW-0002-2026');
        $foreign = $this->entry([], $otherCase);

        $this->expectException(InvalidArgumentException::class);

        app(CollectionAccountService::class)->issue($this->case, $this->admin, [$foreign->id], now(), null, 'Honorarios');
    }

    public function test_paying_marks_entries_as_billed_and_voiding_releases_them(): void
    {
        $service = app(CollectionAccountService::class);
        $entry = $this->entry(['amount' => 300000]);

        $paid = $service->issue($this->case, $this->admin, [$entry->id], now(), null, 'Honorarios');
        $service->markPaid($paid);
        $this->assertSame('pagada', $paid->fresh()->status);
        $this->assertTrue($entry->fresh()->is_billed);

        $other = $this->entry(['amount' => 200000]);
        $voided = $service->issue($this->case, $this->admin, [$other->id], now(), null, 'Honorarios');
        $service->void($voided);

        $this->assertSame('anulada', $voided->fresh()->status);
        $this->assertNull($other->fresh()->collection_account_id);
        $this->assertSame([$other->id], $service->pendingEntries($this->case)->pluck('id')->all());
        $this->assertSame(3, $service->issue($this->case, $this->admin, [$other->id], now(), null, 'Honorarios')->number);
    }

    public function test_amount_is_written_in_words(): void
    {
        $this->assertSame('UN PESO M/CTE', CollectionAccountService::amountInWords(1));
        $this->assertSame('VEINTIÚN PESOS M/CTE', CollectionAccountService::amountInWords(21));
        $this->assertSame('UN MILLÓN DE PESOS M/CTE', CollectionAccountService::amountInWords(1000000));
        $this->assertSame('OCHOCIENTOS CUARENTA Y CINCO MIL PESOS M/CTE', CollectionAccountService::amountInWords(845000));
    }

    public function test_pdf_shows_the_collection_account_data(): void
    {
        $entry = $this->entry(['description' => 'Contestación de la demanda', 'amount' => 845000]);
        $service = app(CollectionAccountService::class);
        $account = $service->issue($this->case, $this->admin, [$entry->id], now(), now()->addDays(15), 'Honorarios profesionales');

        $html = view('reports.collection-account', [
            'account' => $account,
            'logo' => null,
            'totalInWords' => CollectionAccountService::amountInWords(845000),
        ])->render();

        $this->assertStringContainsString('CUENTA DE COBRO', $html);
        $this->assertStringContainsString('N.º 0001', $html);
        $this->assertStringContainsString('DEBE A:', $html);
        $this->assertStringContainsString('RUIZ ABOGADOS S.A.S.', $html);
        $this->assertStringContainsString('$845.000', $html);
        $this->assertStringContainsString('OCHOCIENTOS CUARENTA Y CINCO MIL PESOS M/CTE', $html);
        $this->assertStringContainsString('Bancolombia', $html);
        $this->assertStringContainsString('No responsable de IVA.', $html);
        $this->assertStringStartsWith('%PDF', $service->pdf($account)->output());
    }

    public function test_lawyer_generates_the_account_from_the_case_tab(): void
    {
        $this->actingAs($this->admin);
        $entry = $this->entry(['amount' => 500000]);

        $this->manager()
            ->callTableAction('issue_collection_account', data: [
                'entries' => [$entry->id],
                'concept' => 'Honorarios del proceso',
                'issued_on' => '2026-12-01',
                'due_on' => '2026-12-16',
            ])
            ->assertHasNoTableActionErrors()
            ->assertFileDownloaded('Cuenta_de_cobro_0001.pdf');

        $account = CollectionAccount::sole();
        $this->assertSame('Honorarios del proceso', $account->concept);
        $this->assertSame('2026-12-16', $account->due_on->toDateString());
    }

    public function test_read_only_collaborator_cannot_issue_accounts(): void
    {
        $collaborator = User::factory()->create(['firm_id' => $this->firm->id, 'role' => 'colaborador']);
        CasePermission::create(['user_id' => $collaborator->id, 'legal_case_id' => $this->case->id, 'permissions' => ['case.view'], 'assigned_by' => $this->admin->id]);
        $this->actingAs($collaborator);
        $this->entry();

        $this->manager()->assertTableActionHidden('issue_collection_account');
    }

    private function manager(): mixed
    {
        return Livewire::test(CollectionAccountsRelationManager::class, [
            'ownerRecord' => $this->case,
            'pageClass' => ViewLegalCase::class,
        ]);
    }

    private function makeCase(string $number): LegalCase
    {
        return LegalCase::factory()->create([
            'firm_id' => $this->firm->id,
            'user_id' => $this->admin->id,
            'client_id' => Client::factory()->create(['firm_id' => $this->firm->id, 'user_id' => $this->admin->id])->id,
            'status' => 'en_progreso',
            'case_number' => $number,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function entry(array $attributes = [], ?LegalCase $case = null): BillingEntry
    {
        return BillingEntry::factory()->create(array_merge([
            'legal_case_id' => ($case ?? $this->case)->id,
            'user_id' => $this->admin->id,
            'entry_date' => now()->subDays(3),
        ], $attributes));
    }
}
