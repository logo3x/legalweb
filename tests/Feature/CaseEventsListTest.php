<?php

namespace Tests\Feature;

use App\Filament\Resources\CaseEvents\Pages\CreateCaseEvent;
use App\Filament\Resources\CaseEvents\Pages\ListCaseEvents;
use App\Models\CaseEvent;
use App\Models\Firm;
use App\Models\LegalCase;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CaseEventsListTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private LegalCase $case;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $firm = Firm::factory()->create();
        $this->admin = User::factory()->create(['firm_id' => $firm->id, 'role' => 'admin']);
        $this->case = LegalCase::factory()->create(['firm_id' => $firm->id, 'user_id' => $this->admin->id, 'title' => 'Ejecutivo de Ana Ruiz vs Banco Demo']);
    }

    public function test_list_shows_readable_types_and_the_case_title(): void
    {
        $event = CaseEvent::factory()->create(['legal_case_id' => $this->case->id, 'title' => 'Auto que libra mandamiento de pago', 'event_type' => 'notificacion']);

        $this->actingAs($this->admin);

        Livewire::test(ListCaseEvents::class)
            ->loadTable()
            ->assertCanSeeTableRecords([$event])
            ->assertSee('Nueva actuación')
            ->assertSee('Quitar filtros')
            ->assertSee('Notificación')
            ->assertSee('Ejecutivo de Ana Ruiz vs Banco Demo')
            ->assertSee('Auto que libra mandamiento de pago');
    }

    public function test_new_event_is_registered_by_the_current_user_by_default(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateCaseEvent::class)
            ->assertSee('Nueva actuación')
            ->fillForm([
                'legal_case_id' => $this->case->id,
                'title' => 'Radiqué memorial de impulso procesal',
                'event_date' => now()->format('Y-m-d H:i:s'),
                'event_type' => 'memorial',
                'is_milestone' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $event = CaseEvent::where('title', 'Radiqué memorial de impulso procesal')->firstOrFail();

        $this->assertSame($this->admin->id, $event->user_id);
        $this->assertTrue($event->is_milestone);
    }
}
