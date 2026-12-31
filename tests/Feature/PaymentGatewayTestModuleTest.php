<?php

namespace Tests\Feature;

use App\Filament\Resources\PaymentTests\Pages\ListPaymentTests;
use App\Filament\Resources\PaymentTests\PaymentTestResource;
use App\Filament\Resources\Subscriptions\Pages\ListSubscriptions;
use App\Models\Firm;
use App\Models\PaymentTest;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Super Admin > Prueba de pasarela: pagos de monto bajo con Wompi que nunca activan planes,
 * y verificacion manual de pagos pendientes.
 */
class PaymentGatewayTestModuleTest extends TestCase
{
    use RefreshDatabase;

    private const EVENTS_SECRET = 'eventos_de_prueba';

    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        config([
            'services.wompi.public_key' => 'pub_test_llave',
            'services.wompi.private_key' => 'prv_test_llave',
            'services.wompi.integrity_secret' => 'test_integrity_secreto',
            'services.wompi.events_secret' => self::EVENTS_SECRET,
            'services.wompi.base_url' => 'https://sandbox.wompi.co/v1',
            'services.wompi.origin' => 'legalweb',
        ]);
        $this->superadmin = User::factory()->create(['role' => 'superadmin', 'firm_id' => null]);
    }

    /**
     * @return array<string, mixed>
     */
    private function transaction(PaymentTest $test, string $status = 'APPROVED', array $overrides = []): array
    {
        return array_merge([
            'id' => '1234-1700000000-00099',
            'status' => $status,
            'reference' => $test->reference,
            'amount_in_cents' => $test->amount_in_cents,
            'currency' => 'COP',
            'payment_method_type' => 'NEQUI',
            'created_at' => '2026-12-31T10:00:00.000Z',
        ], $overrides);
    }

    public function test_only_the_superadmin_can_open_the_module(): void
    {
        $this->actingAs($this->superadmin)->get(PaymentTestResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Prueba de pasarela')
            ->assertSee('Pruebas (no se cobra dinero)');

        $admin = User::factory()->create(['role' => 'admin', 'firm_id' => Firm::factory()->create()->id]);
        $this->actingAs($admin)->get(PaymentTestResource::getUrl('index'))->assertForbidden();
    }

    public function test_starting_a_test_payment_redirects_to_wompi_with_a_signed_test_reference(): void
    {
        $this->actingAs($this->superadmin);

        Livewire::test(ListPaymentTests::class)
            ->callAction('pagar', data: ['amount' => 2000])
            ->assertHasNoActionErrors()
            ->assertRedirectContains('https://checkout.wompi.co/p/?');

        $test = PaymentTest::sole();
        $this->assertStringStartsWith('LEGALWEB-TEST-', $test->reference);
        $this->assertSame(200000, $test->amount_in_cents);
        $this->assertSame('test', $test->environment);
        $this->assertSame('pending', $test->status);
        $this->assertSame($this->superadmin->id, $test->user_id);
    }

    public function test_amounts_below_the_wompi_minimum_are_rejected(): void
    {
        $this->actingAs($this->superadmin);

        Livewire::test(ListPaymentTests::class)
            ->callAction('pagar', data: ['amount' => 1000])
            ->assertHasActionErrors(['amount']);

        $this->assertSame(0, PaymentTest::count());
    }

    public function test_callback_records_the_result_without_activating_any_plan(): void
    {
        $test = PaymentTest::factory()->create();
        Http::fake(['*/transactions/*' => Http::response(['data' => $this->transaction($test)])]);

        $this->actingAs($this->superadmin)
            ->get('/wompi/callback?id=1234-1700000000-00099')
            ->assertRedirect(PaymentTestResource::getUrl('index'));

        $test->refresh();
        $this->assertSame('approved', $test->status);
        $this->assertSame('NEQUI', $test->payment_method);
        $this->assertNotNull($test->approved_at);
        $this->assertSame(0, Subscription::count());
    }

    public function test_a_transaction_with_another_amount_is_not_trusted(): void
    {
        $test = PaymentTest::factory()->create();

        $this->assertFalse($test->applyTransaction($this->transaction($test, 'APPROVED', ['amount_in_cents' => 1])));
        $this->assertSame('pending', $test->fresh()->status);
    }

    public function test_signed_webhook_updates_the_test_payment(): void
    {
        $test = PaymentTest::factory()->create();
        $transaction = $this->transaction($test, 'DECLINED');
        Http::fake(['*/transactions/*' => Http::response(['data' => $transaction])]);
        $timestamp = 1760000000;

        $this->postJson(route('wompi.webhook'), [
            'event' => 'transaction.updated',
            'data' => ['transaction' => $transaction],
            'signature' => [
                'properties' => ['transaction.id', 'transaction.status', 'transaction.amount_in_cents'],
                'checksum' => hash('sha256', $transaction['id'].'DECLINED'.$transaction['amount_in_cents'].$timestamp.self::EVENTS_SECRET),
            ],
            'timestamp' => $timestamp,
        ])->assertOk();

        $this->assertSame('declined', $test->fresh()->status);
    }

    public function test_verify_button_looks_up_the_reference_with_the_private_key(): void
    {
        $test = PaymentTest::factory()->create();
        Http::fake(['*/transactions?*' => Http::response(['data' => [
            $this->transaction($test, 'DECLINED', ['id' => 'a-1', 'created_at' => '2026-12-31T09:00:00.000Z']),
            $this->transaction($test, 'APPROVED', ['id' => 'a-2', 'created_at' => '2026-12-31T09:05:00.000Z']),
        ]])]);

        $this->actingAs($this->superadmin);
        Livewire::test(ListPaymentTests::class)->callTableAction('verificar', $test);

        $this->assertSame('approved', $test->fresh()->status);
        $this->assertSame('a-2', $test->fresh()->wompi_transaction_id);
        Http::assertSent(fn ($request): bool => $request->hasHeader('Authorization', 'Bearer prv_test_llave')
            && str_contains($request->url(), 'reference='.$test->reference));
    }

    public function test_pending_subscription_can_be_verified_and_activated_from_the_list(): void
    {
        $firm = Firm::factory()->create();
        $plan = Plan::create(['name' => 'Pro', 'slug' => 'pro', 'price_monthly' => 50000, 'price_yearly' => 250000]);
        $subscription = Subscription::create([
            'firm_id' => $firm->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'amount_in_cents' => 5000000,
            'status' => 'pending',
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
            'wompi_reference' => 'LEGALWEB-1-pro-1760000000-abcdef',
        ]);
        Http::fake(['*/transactions?*' => Http::response(['data' => [[
            'id' => 'b-1', 'status' => 'APPROVED', 'reference' => $subscription->wompi_reference,
            'amount_in_cents' => 5000000, 'currency' => 'COP',
        ]]])]);

        $this->actingAs($this->superadmin);
        Livewire::test(ListSubscriptions::class)->callTableAction('verificar_wompi', $subscription);

        $this->assertSame('active', $subscription->fresh()->status);
    }

    public function test_scheduled_verification_updates_pending_test_payments(): void
    {
        $test = PaymentTest::factory()->create();
        Http::fake(['*/transactions?*' => Http::response(['data' => [$this->transaction($test)]])]);

        $this->artisan('app:verify-pending-payments')->assertSuccessful();

        $this->assertSame('approved', $test->fresh()->status);
    }
}
