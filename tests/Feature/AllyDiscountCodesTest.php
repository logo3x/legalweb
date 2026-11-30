<?php

namespace Tests\Feature;

use App\Models\DiscountCode;
use App\Models\DiscountRedemption;
use App\Models\Firm;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Codigos de aliados: existen tras migrar y cada firma puede usar un codigo una sola vez.
 */
class AllyDiscountCodesTest extends TestCase
{
    use RefreshDatabase;

    public function test_ally_codes_are_created_by_the_migration(): void
    {
        $this->assertSame(20, (int) DiscountCode::where('code', 'ALIADO-COLEGIO')->value('amount'));
        $this->assertSame(20, (int) DiscountCode::where('code', 'ALIADO-POSGRADO')->value('amount'));
        $this->assertSame(30, (int) DiscountCode::where('code', 'ALIADO-CONSULTORIO')->value('amount'));
        $this->assertNull(DiscountCode::where('code', 'ALIADO-COLEGIO')->sole()->validateForPlan());
    }

    public function test_a_firm_cannot_use_the_same_code_twice(): void
    {
        $plan = Plan::create(['name' => 'Básico', 'slug' => 'basico', 'price_monthly' => 29900, 'price_yearly' => 149500, 'is_active' => true]);
        $firm = Firm::factory()->create();
        $admin = User::factory()->create(['firm_id' => $firm->id, 'role' => 'admin']);
        $code = DiscountCode::where('code', 'ALIADO-COLEGIO')->sole();

        $this->actingAs($admin)
            ->post(route('wompi.checkout'), ['plan_id' => $plan->id, 'billing_cycle' => 'monthly', 'discount_code' => 'ALIADO-COLEGIO'])
            ->assertRedirect();
        $this->assertSame(2392000, Subscription::where('firm_id', $firm->id)->latest('id')->value('amount_in_cents'));

        DiscountRedemption::create(['discount_code_id' => $code->id, 'firm_id' => $firm->id, 'plan_id' => $plan->id, 'original_amount' => 29900, 'discount_amount' => 5980, 'final_amount' => 23920]);

        $this->actingAs($admin)
            ->post(route('wompi.checkout'), ['plan_id' => $plan->id, 'billing_cycle' => 'monthly', 'discount_code' => 'ALIADO-COLEGIO'])
            ->assertRedirect('/admin/planes')
            ->assertSessionHas('error', 'Su firma ya usó este código en un pago anterior.');

        // Otra firma si puede usarlo.
        $other = User::factory()->create(['firm_id' => Firm::factory()->create()->id, 'role' => 'admin']);
        $this->actingAs($other)
            ->post(route('wompi.checkout'), ['plan_id' => $plan->id, 'billing_cycle' => 'monthly', 'discount_code' => 'ALIADO-COLEGIO'])
            ->assertSessionMissing('error');
    }
}
