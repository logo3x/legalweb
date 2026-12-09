<?php

namespace Tests\Feature;

use App\Models\DiscountCode;
use App\Models\Firm;
use App\Models\Plan;
use App\Models\ReferralReward;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\ReferralRewardNotification;
use App\Services\ReferralProgram;
use App\Services\SubscriptionActivator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

/**
 * Programa de referidos: 10 % al invitado en su primer pago y 1 mes gratis para quien invita.
 */
class ReferralProgramTest extends TestCase
{
    use RefreshDatabase;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.wompi.origin' => 'legalweb']);
        $this->plan = Plan::create(['name' => 'Básico', 'slug' => 'basico', 'price_monthly' => 29900, 'price_yearly' => 149500, 'is_active' => true]);
    }

    private function firmWithAdmin(array $firm = []): array
    {
        $firm = Firm::factory()->create($firm);
        $admin = User::factory()->create(['firm_id' => $firm->id, 'role' => 'admin']);

        return [$firm, $admin];
    }

    private function paidSubscription(Firm $firm, string $status = 'active', ?string $endsAt = null): Subscription
    {
        return Subscription::create([
            'firm_id' => $firm->id,
            'plan_id' => $this->plan->id,
            'billing_cycle' => 'monthly',
            'amount_in_cents' => 2990000,
            'status' => $status,
            'starts_at' => now(),
            'ends_at' => $endsAt ?? now()->addMonth(),
            'wompi_reference' => 'LEGALWEB-'.$firm->id.'-'.Str::random(8),
        ]);
    }

    private function approve(Subscription $subscription): bool
    {
        return app(SubscriptionActivator::class)->activate($subscription, [
            'id' => 'tx-'.$subscription->id,
            'status' => 'APPROVED',
            'reference' => $subscription->wompi_reference,
            'currency' => 'COP',
            'amount_in_cents' => $subscription->amount_in_cents,
        ]);
    }

    public function test_each_firm_gets_a_stable_easy_to_read_code(): void
    {
        $firm = Firm::factory()->create();

        $code = $firm->referralCode();

        $this->assertMatchesRegularExpression('/^[A-HJKMNP-Z2-9]{8}$/', $code);
        $this->assertSame($code, $firm->fresh()->referralCode());
        $this->assertSame(url('/').'/?ref='.$code, $firm->referralUrl());
    }

    public function test_landing_with_a_valid_code_shows_the_discount_and_remembers_it(): void
    {
        $code = Firm::factory()->create()->referralCode();

        $this->get('/?ref='.$code)
            ->assertOk()
            ->assertSee('Un colega lo invitó a LegalWeb.')
            ->assertCookie(ReferralProgram::COOKIE, $code);

        $this->get('/?ref=NOEXISTE1')->assertOk()->assertDontSee('Un colega lo invitó a LegalWeb.');
    }

    public function test_signing_up_with_google_after_the_invitation_links_the_new_firm(): void
    {
        Notification::fake();
        [$referrer] = $this->firmWithAdmin();
        $googleUser = (new SocialiteUser)->map(['id' => 'g-1', 'email' => 'nuevo@estudio.co', 'name' => 'Nuevo Abogado', 'avatar' => null])
            ->setRaw(['email_verified' => true]);
        Socialite::shouldReceive('driver->user')->andReturn($googleUser);

        $this->withCookie(ReferralProgram::COOKIE, $referrer->referralCode())
            ->get('/auth/google/callback')
            ->assertRedirect('/admin/onboarding');

        $newFirm = User::where('email', 'nuevo@estudio.co')->sole()->firm;
        $this->assertSame($referrer->id, $newFirm->referred_by_firm_id);
    }

    public function test_invited_firm_gets_ten_percent_on_its_first_payment_only(): void
    {
        [$referrer] = $this->firmWithAdmin();
        [$invited, $admin] = $this->firmWithAdmin(['referred_by_firm_id' => $referrer->id]);

        $this->actingAs($admin)->post(route('wompi.checkout'), ['plan_id' => $this->plan->id, 'billing_cycle' => 'monthly'])->assertRedirect();

        $first = Subscription::where('firm_id', $invited->id)->latest('id')->first();
        $this->assertTrue($first->is_referral_discount);
        $this->assertSame(2691000, $first->amount_in_cents);
        $this->assertSame(2990, (int) $first->discount_amount);

        $this->approve($first);

        $this->actingAs($admin)->post(route('wompi.checkout'), ['plan_id' => $this->plan->id, 'billing_cycle' => 'monthly'])->assertRedirect();
        $second = Subscription::where('firm_id', $invited->id)->latest('id')->first();
        $this->assertFalse($second->is_referral_discount);
        $this->assertSame(2990000, $second->amount_in_cents);
    }

    public function test_a_bigger_discount_code_replaces_the_referral_discount(): void
    {
        [$referrer] = $this->firmWithAdmin();
        [$invited, $admin] = $this->firmWithAdmin(['referred_by_firm_id' => $referrer->id]);
        DiscountCode::create(['code' => 'MITAD', 'type' => DiscountCode::TYPE_PERCENT, 'amount' => 50, 'is_active' => true, 'current_uses' => 0]);

        $this->actingAs($admin)->post(route('wompi.checkout'), ['plan_id' => $this->plan->id, 'billing_cycle' => 'monthly', 'discount_code' => 'MITAD'])->assertRedirect();

        $subscription = Subscription::where('firm_id', $invited->id)->sole();
        $this->assertFalse($subscription->is_referral_discount);
        $this->assertNotNull($subscription->discount_code_id);
        $this->assertSame(1495000, $subscription->amount_in_cents);
    }

    public function test_referrer_with_a_paid_plan_gets_one_more_month_when_the_invited_firm_pays(): void
    {
        Notification::fake();
        Queue::fake();
        [$referrer, $referrerAdmin] = $this->firmWithAdmin();
        $referrerPlan = $this->paidSubscription($referrer, 'active', now()->addDays(10)->toDateTimeString());
        [$invited] = $this->firmWithAdmin(['referred_by_firm_id' => $referrer->id]);

        $this->assertTrue($this->approve($this->paidSubscription($invited, 'pending')));

        $this->assertTrue($referrerPlan->fresh()->ends_at->isSameDay(now()->addDays(10)->addMonth()));
        $reward = ReferralReward::sole();
        $this->assertSame(ReferralReward::STATUS_APPLIED, $reward->status);
        $this->assertSame($invited->id, $reward->referred_firm_id);
        Notification::assertSentTo($referrerAdmin, ReferralRewardNotification::class, fn (ReferralRewardNotification $n): bool => $n->status === ReferralReward::STATUS_APPLIED);
    }

    public function test_referrer_without_a_paid_plan_keeps_the_month_for_its_next_payment(): void
    {
        Notification::fake();
        Queue::fake();
        [$referrer] = $this->firmWithAdmin();
        [$invited] = $this->firmWithAdmin(['referred_by_firm_id' => $referrer->id]);

        $this->approve($this->paidSubscription($invited, 'pending'));

        $this->assertSame(1, $referrer->fresh()->referral_credit_months);
        $this->assertSame(ReferralReward::STATUS_BANKED, ReferralReward::sole()->status);

        // Cuando quien invito paga, el mes guardado se suma a su plan.
        $own = $this->paidSubscription($referrer, 'pending', now()->addMonth()->toDateTimeString());
        $this->approve($own);

        $this->assertTrue($own->fresh()->ends_at->isSameDay(now()->addMonths(2)));
        $this->assertSame(0, $referrer->fresh()->referral_credit_months);
        $this->assertSame(ReferralReward::STATUS_APPLIED, ReferralReward::sole()->status);
    }

    public function test_only_the_first_payment_of_the_invited_firm_is_rewarded(): void
    {
        Notification::fake();
        Queue::fake();
        [$referrer] = $this->firmWithAdmin();
        [$invited] = $this->firmWithAdmin(['referred_by_firm_id' => $referrer->id]);

        $this->approve($this->paidSubscription($invited, 'pending'));
        $this->approve($this->paidSubscription($invited, 'pending'));

        $this->assertSame(1, ReferralReward::count());
        $this->assertSame(1, $referrer->fresh()->referral_credit_months);
    }

    public function test_rewards_stop_at_twelve_months_per_year(): void
    {
        Notification::fake();
        Queue::fake();
        [$referrer] = $this->firmWithAdmin();

        foreach (range(1, 13) as $i) {
            [$invited] = $this->firmWithAdmin(['referred_by_firm_id' => $referrer->id]);
            $this->approve($this->paidSubscription($invited, 'pending'));
        }

        $this->assertSame(12, ReferralReward::count());
        $this->assertSame(12, $referrer->fresh()->referral_credit_months);
    }

    public function test_invite_page_shows_the_link_and_results_to_admins_only(): void
    {
        [$firm, $admin] = $this->firmWithAdmin();
        Firm::factory()->count(2)->create(['referred_by_firm_id' => $firm->id]);

        $this->actingAs($admin)->get('/admin/invitar-colegas')
            ->assertOk()
            ->assertSee($firm->fresh()->referralUrl())
            ->assertSee('Enviar por WhatsApp')
            ->assertSeeInOrder(['2', 'colegas se registraron con su enlace']);

        $member = User::factory()->create(['firm_id' => $firm->id, 'role' => 'colaborador']);
        $this->actingAs($member)->get('/admin/invitar-colegas')->assertForbidden();
    }

    public function test_plan_page_tells_the_invited_firm_about_its_discount(): void
    {
        [$referrer] = $this->firmWithAdmin();
        [, $admin] = $this->firmWithAdmin(['referred_by_firm_id' => $referrer->id]);

        $this->actingAs($admin)->get('/admin/planes')
            ->assertOk()
            ->assertSee('10 % de descuento en su primer pago', false);
    }
}
