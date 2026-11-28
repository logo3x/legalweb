<?php

namespace Tests\Feature;

use App\Filament\Resources\LegalCases\Pages\ListLegalCases;
use App\Filament\Resources\LegalCases\Pages\ViewLegalCase;
use App\Jobs\SyncCaseActuaciones;
use App\Models\CaseEvent;
use App\Models\Client;
use App\Models\Firm;
use App\Models\LegalCase;
use App\Models\Plan;
use App\Models\Reminder;
use App\Models\Subscription;
use App\Models\User;
use App\Services\CaseMonitoring;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Al bajar de plan no se borra nada: los procesos que pasan el cupo quedan sin vigilancia,
 * el abogado elige cuales vigilar (en Gratuito, un cambio por semana) y al mejorar el plan
 * se vuelven a vigilar todos.
 */
class CaseMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private Plan $free;

    private Plan $basico;

    private Plan $pro;

    private Firm $firm;

    private User $admin;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        Http::fake();

        $this->free = Plan::create(['name' => 'Gratuito', 'slug' => 'gratuito', 'price_monthly' => 0, 'price_yearly' => 0, 'max_cases' => 3, 'max_users' => 1, 'ai_monthly_limit' => 5, 'sync_every_days' => 1, 'is_active' => true]);
        $this->basico = Plan::create(['name' => 'Básico', 'slug' => 'basico', 'price_monthly' => 29900, 'price_yearly' => 149500, 'max_cases' => 20, 'max_users' => 1, 'ai_monthly_limit' => 15, 'sync_every_days' => 1, 'is_active' => true]);
        $this->pro = Plan::create(['name' => 'Profesional', 'slug' => 'pro', 'price_monthly' => 120000, 'price_yearly' => 600000, 'max_cases' => 0, 'max_users' => 3, 'is_active' => true]);

        $this->firm = Firm::factory()->create();
        $this->admin = User::factory()->create(['firm_id' => $this->firm->id, 'role' => 'admin']);
        $this->client = Client::factory()->create(['firm_id' => $this->firm->id, 'user_id' => $this->admin->id]);
    }

    private function subscribe(Plan $plan, array $attributes = []): Subscription
    {
        return Subscription::create([
            'firm_id' => $this->firm->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now()->subMonths(4),
            ...$attributes,
        ]);
    }

    private function onFreePlan(): Subscription
    {
        $this->travelTo('2027-02-15 10:00:00');

        return $this->subscribe($this->free, ['trial_ends_at' => now()->subMonth()]);
    }

    /**
     * @return list<LegalCase>
     */
    private function cases(int $count): array
    {
        return LegalCase::factory()->count($count)->create([
            'firm_id' => $this->firm->id,
            'client_id' => $this->client->id,
            'user_id' => $this->admin->id,
            'status' => 'abierto',
            'is_demo' => false,
        ])->all();
    }

    private function monitoring(): CaseMonitoring
    {
        return CaseMonitoring::for($this->firm->fresh());
    }

    public function test_free_plan_keeps_the_three_most_urgent_cases_monitored_and_deletes_nothing(): void
    {
        $this->travelTo('2027-02-15 10:00:00');
        $cases = $this->cases(6);

        // Los de termino mas cercano van primero; despues, los de actuacion mas reciente.
        Reminder::factory()->create(['firm_id' => $this->firm->id, 'user_id' => $this->admin->id, 'legal_case_id' => $cases[4]->id, 'due_date' => now()->addDays(2)]);
        Reminder::factory()->create(['firm_id' => $this->firm->id, 'user_id' => $this->admin->id, 'legal_case_id' => $cases[2]->id, 'due_date' => now()->addDays(5)]);
        CaseEvent::factory()->create(['legal_case_id' => $cases[5]->id, 'event_date' => now()->subDay()]);

        // Al pasar al plan Gratuito se reajusta solo.
        $this->subscribe($this->free, ['trial_ends_at' => now()->subMonth()]);

        $this->assertSame(6, LegalCase::count(), 'No se borra ningun proceso.');
        $this->assertEqualsCanonicalizing(
            [$cases[4]->id, $cases[2]->id, $cases[5]->id],
            LegalCase::whereNull('monitoring_paused_at')->pluck('id')->all(),
        );
        $this->assertSame(['paused' => 0, 'resumed' => 0], $this->monitoring()->rebalance(), 'Volver a ajustar no cambia nada.');
    }

    public function test_trial_and_unlimited_plans_monitor_everything(): void
    {
        $this->subscribe($this->free, ['trial_ends_at' => now()->addMonth()]);
        $this->cases(10);

        $this->monitoring()->rebalance();

        $this->assertSame(0, LegalCase::whereNotNull('monitoring_paused_at')->count());
    }

    public function test_upgrading_monitors_every_case_again(): void
    {
        $this->cases(6);
        $subscription = $this->onFreePlan();
        $this->monitoring()->rebalance();
        $this->assertSame(3, LegalCase::whereNotNull('monitoring_paused_at')->count());

        LegalCase::query()->update(['external_case_number' => '11001310300120260000100']);
        Queue::fake();

        $subscription->update(['status' => 'cancelled']);
        $this->subscribe($this->pro);

        $this->assertSame(0, LegalCase::whereNotNull('monitoring_paused_at')->count(), 'Se reajusta solo al cambiar de plan.');
        Queue::assertPushed(SyncCaseActuaciones::class, 3); // Los 3 que estaban sin vigilancia se ponen al dia de inmediato.
    }

    public function test_closing_a_monitored_case_frees_its_slot_for_the_next_one(): void
    {
        $cases = $this->cases(4);
        $this->onFreePlan();
        $this->monitoring()->rebalance();

        $monitored = LegalCase::whereNull('monitoring_paused_at')->first();
        $paused = LegalCase::whereNotNull('monitoring_paused_at')->sole();

        $monitored->update(['status' => 'cerrado']);

        $this->assertNull($paused->fresh()->monitoring_paused_at, 'El cupo libre se ocupa con el proceso que estaba sin vigilancia.');
        $this->assertSame(3, $this->monitoring()->monitoredCount());
        $this->assertCount(4, $cases);
    }

    public function test_free_plan_allows_one_swap_per_week(): void
    {
        $this->cases(5);
        $this->onFreePlan();
        $monitoring = $this->monitoring();
        $monitoring->rebalance();

        [$first, $second] = LegalCase::whereNotNull('monitoring_paused_at')->get()->all();
        $toPause = LegalCase::whereNull('monitoring_paused_at')->first();

        $monitoring->swap($first, $toPause);
        $this->assertNull($first->fresh()->monitoring_paused_at);
        $this->assertNotNull($toPause->fresh()->monitoring_paused_at);

        $other = LegalCase::whereNull('monitoring_paused_at')->where('id', '!=', $first->id)->first();

        try {
            $this->monitoring()->swap($second->fresh(), $other);
            $this->fail('En Gratuito no se puede cambiar dos veces la misma semana.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('un proceso vigilado por semana', $e->getMessage());
        }

        $this->travel(7)->days();
        $this->monitoring()->swap($second->fresh(), $other->fresh());
        $this->assertNull($second->fresh()->monitoring_paused_at);
    }

    public function test_paid_plans_can_swap_freely(): void
    {
        $this->travelTo('2027-02-15 10:00:00');
        $this->subscribe($this->basico);
        $this->cases(22);
        $this->monitoring()->rebalance();
        $this->assertSame(2, LegalCase::whereNotNull('monitoring_paused_at')->count());

        foreach (LegalCase::whereNotNull('monitoring_paused_at')->get() as $paused) {
            $this->monitoring()->swap($paused, LegalCase::whereNull('monitoring_paused_at')->where('id', '!=', $paused->id)->first());
        }

        $this->assertSame(20, $this->monitoring()->monitoredCount());
    }

    public function test_nightly_sync_skips_unmonitored_cases(): void
    {
        Queue::fake();
        $this->cases(5);
        $this->onFreePlan();
        LegalCase::query()->update(['external_case_number' => '11001310300120260000100', 'last_tyba_sync' => null]);

        $this->artisan('app:sync-tyba-actuaciones')->assertSuccessful();

        Queue::assertPushed(SyncCaseActuaciones::class, 3);
    }

    public function test_lawyer_picks_which_case_to_monitor_from_the_list(): void
    {
        $this->cases(4);
        $this->onFreePlan();
        $this->monitoring()->rebalance();
        $paused = LegalCase::whereNotNull('monitoring_paused_at')->sole();
        $toPause = LegalCase::whereNull('monitoring_paused_at')->first();

        $this->actingAs($this->admin);

        Livewire::test(ListLegalCases::class)
            ->assertSee('Su plan vigila 3 procesos. 1 proceso queda sin vigilancia')
            ->assertTableActionVisible('monitor_case', $paused)
            ->assertTableActionHidden('monitor_case', $toPause)
            ->callTableAction('monitor_case', $paused, data: ['pause_id' => $toPause->id])
            ->assertNotified('Proceso vigilado');

        $this->assertNull($paused->fresh()->monitoring_paused_at);
        $this->assertNotNull($toPause->fresh()->monitoring_paused_at);
    }

    public function test_unmonitored_case_cannot_be_synced_by_hand(): void
    {
        $this->cases(4);
        $this->onFreePlan();
        $this->monitoring()->rebalance();
        $paused = LegalCase::whereNotNull('monitoring_paused_at')->sole();
        $paused->update(['external_case_number' => '11001310300120260000100']);

        $this->actingAs($this->admin);

        Livewire::test(ViewLegalCase::class, ['record' => $paused->getRouteKey()])
            ->assertActionHidden('sync_tyba')
            ->assertActionVisible('monitor_case')
            ->assertSee('Sin vigilancia');
    }

    public function test_extra_users_are_paused_and_the_admin_keeps_access(): void
    {
        $lawyer = User::factory()->create(['firm_id' => $this->firm->id, 'role' => 'abogado']);
        $this->onFreePlan();
        $this->monitoring()->rebalance();

        $this->assertNull($this->admin->fresh()->access_paused_at);
        $this->assertNotNull($lawyer->fresh()->access_paused_at);

        $this->actingAs($lawyer->fresh())
            ->get('/admin')
            ->assertRedirect(route('filament.admin.auth.login'));

        $this->get(route('filament.admin.auth.login'))->assertSee('Su acceso está en pausa');

        $this->subscribe($this->pro);
        $this->assertNull($lawyer->fresh()->access_paused_at, 'Al mejorar el plan vuelve a entrar.');
    }
}
