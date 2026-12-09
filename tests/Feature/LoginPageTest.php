<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Models\Firm;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Acceso: Google como opcion principal; correo y contrasena solo detras de ?con-clave=1.
 */
class LoginPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_login_shows_only_google_by_default(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Continuar con Google')
            ->assertSee('Entrar con correo y contraseña')
            ->assertDontSee('type="password"', false);
    }

    public function test_password_form_appears_with_the_link(): void
    {
        $this->get('/admin/login?con-clave=1')
            ->assertOk()
            ->assertSee('type="password"', false)
            ->assertSeeInOrder(['type="password"', 'Continuar con Google', 'Volver a entrar solo con Google'], false);
    }

    public function test_superadmin_can_still_sign_in_with_password(): void
    {
        $user = User::factory()->create([
            'firm_id' => Firm::factory()->create()->id,
            'role' => 'superadmin',
            'email' => 'super@example.com',
            'password' => bcrypt('Clave-Segura-2026'),
        ]);

        Livewire::withQueryParams(['con-clave' => '1'])
            ->test(Login::class)
            ->assertSet('withPassword', true)
            ->fillForm(['email' => 'super@example.com', 'password' => 'Clave-Segura-2026'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_google_error_is_shown_on_the_login_page(): void
    {
        $this->withSession(['error' => 'Su correo de Google no esta verificado.'])
            ->get('/admin/login')
            ->assertSee('Su correo de Google no esta verificado.');
    }
}
