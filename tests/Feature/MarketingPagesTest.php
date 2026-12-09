<?php

namespace Tests\Feature;

use App\Models\MarketingLead;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Notifications\TermCalculatorResultNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Paginas publicas de marketing: guias, calculadora de terminos con captura de contactos,
 * sitemap y medicion de registros.
 */
class MarketingPagesTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'token-n8n-de-prueba-suficientemente-largo';

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('es');
        config([
            'services.n8n.webhook_url' => 'https://n8n.example.com/webhook/legalweb',
            'services.n8n.webhook_secret' => 'secreto',
            'services.n8n.events' => '*',
            'services.n8n.api_token' => self::TOKEN,
        ]);
    }

    public function test_guides_index_and_every_guide_render_with_article_data(): void
    {
        $index = $this->get(route('marketing.guides'))->assertOk();

        foreach (config('guides') as $slug => $guide) {
            $index->assertSee($guide['title']);

            $this->get(route('marketing.guide', $slug))
                ->assertOk()
                ->assertSee('<h1>'.e($guide['title']).'</h1>', false)
                ->assertSee('"@type":"Article"', false)
                ->assertSee('<link rel="canonical" href="'.route('marketing.guide', $slug).'">', false)
                ->assertSee('Probar LegalWeb gratis');
        }
    }

    public function test_unknown_guide_returns_404(): void
    {
        $this->get('/guias/no-existe')->assertNotFound();
    }

    public function test_sitemap_lists_public_pages(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();

        $this->assertStringStartsWith('application/xml', $response->headers->get('Content-Type'));
        $response->assertSee('<loc>'.route('marketing.calculator').'</loc>', false);

        foreach (array_keys(config('guides')) as $slug) {
            $response->assertSee('<loc>'.route('marketing.guide', $slug).'</loc>', false);
        }
    }

    public function test_landing_links_to_guides_and_calculator(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('marketing.guides'), false)
            ->assertSee(route('marketing.calculator'), false);
    }

    public function test_calculator_skips_holidays_and_judicial_vacation(): void
    {
        $this->get(route('marketing.calculator', ['fecha' => '2026-12-04', 'dias' => 10, 'modo' => 'estado']))
            ->assertOk()
            ->assertSee('Martes 12 de enero de 2027')
            ->assertSee('07/12/2026')
            ->assertSee('Vacancia judicial')
            ->assertSee('Festivo')
            ->assertSee('noindex, follow', false);
    }

    public function test_calculator_adds_two_business_days_for_data_message_notification(): void
    {
        $this->get(route('marketing.calculator', ['fecha' => '2026-11-09', 'dias' => 10, 'modo' => 'mensaje_datos']))
            ->assertOk()
            ->assertSeeInOrder(['Mensaje de datos enviado', '09/11/2026', 'Notificación surtida', '11/11/2026', 'Primer día del término', '12/11/2026'])
            ->assertSee('Jueves 26 de noviembre de 2026');
    }

    public function test_calculator_shows_errors_on_the_same_page(): void
    {
        $this->get(route('marketing.calculator', ['fecha' => '2026-11-09', 'dias' => 999]))
            ->assertOk()
            ->assertSee('La calculadora cuenta hasta 365 días hábiles.')
            ->assertSee('aria-invalid="true"', false)
            ->assertDontSee('Último día para actuar');
    }

    public function test_sending_the_result_saves_the_contact_once_and_notifies_n8n_only_the_first_time(): void
    {
        Notification::fake();
        Queue::fake();
        $payload = ['fecha' => '2026-12-04', 'dias' => 10, 'modo' => 'estado', 'nombre' => 'Laura Gómez', 'correo' => 'Laura@Example.com', 'autorizo' => '1'];

        $this->post(route('marketing.calculator.send'), $payload)
            ->assertRedirect(route('marketing.calculator', ['fecha' => '2026-12-04', 'dias' => 10, 'modo' => 'estado']))
            ->assertSessionHas('sent_to', 'laura@example.com');
        $this->post(route('marketing.calculator.send'), $payload);

        $lead = MarketingLead::sole();
        $this->assertSame('laura@example.com', $lead->email);
        $this->assertSame('Laura Gómez', $lead->name);
        $this->assertSame(2, $lead->uses_count);
        $this->assertNotNull($lead->consent_at);
        $this->assertSame(MarketingLead::CONSENT_TEXT, $lead->consent_text);
        $this->assertSame(1, WebhookDelivery::where('event', 'lead.created')->count());

        Notification::assertSentToTimes($lead, TermCalculatorResultNotification::class, 2);
        Notification::assertSentTo($lead, TermCalculatorResultNotification::class, function (TermCalculatorResultNotification $notification) use ($lead): bool {
            $mail = $notification->toMail($lead);

            return $mail->subject === 'Vencimiento del término: 12/01/2027'
                && str_contains(implode(' ', $mail->introLines), 'martes 12 de enero de 2027')
                && str_contains(implode(' ', $mail->outroLines), '/correos/baja-contacto/');
        });
    }

    public function test_sending_requires_consent_and_rejects_bots(): void
    {
        Notification::fake();
        $base = ['fecha' => '2026-12-04', 'dias' => 10, 'modo' => 'estado', 'correo' => 'abogado@example.com'];

        $this->post(route('marketing.calculator.send'), $base)->assertSessionHasErrors('autorizo');
        $this->post(route('marketing.calculator.send'), $base + ['autorizo' => '1', 'sitio_web' => 'spam'])->assertSessionHasErrors('sitio_web');

        $this->assertSame(0, MarketingLead::count());
        Notification::assertNothingSent();
    }

    public function test_contact_can_unsubscribe_and_consenting_again_reactivates(): void
    {
        Notification::fake();
        Queue::fake();
        $lead = MarketingLead::factory()->create(['email' => 'socio@example.com']);

        $this->get(URL::signedRoute('lead.unsubscribe', ['lead' => $lead->id]))->assertOk();
        $this->assertNull($lead->fresh()->unsubscribed_at);

        $this->post(URL::signedRoute('lead.unsubscribe.confirm', ['lead' => $lead->id]))->assertOk();
        $this->assertNotNull($lead->fresh()->unsubscribed_at);

        $this->post(route('marketing.calculator.send'), ['fecha' => '2026-12-04', 'dias' => 3, 'modo' => 'estado', 'correo' => 'socio@example.com', 'autorizo' => '1']);
        $this->assertNull($lead->fresh()->unsubscribed_at);
    }

    public function test_n8n_lists_only_subscribed_contacts_with_their_unsubscribe_link(): void
    {
        $active = MarketingLead::factory()->create(['email' => 'activo@example.com']);
        MarketingLead::factory()->unsubscribed()->create(['email' => 'baja@example.com']);

        $this->getJson('/n8n/contactos')->assertUnauthorized();

        $response = $this->getJson('/n8n/contactos', ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('data.0.email', 'activo@example.com');

        $this->assertStringContainsString("/correos/baja-contacto/{$active->id}?", $response->json('data.0.unsubscribe_url'));
    }

    public function test_n8n_contacts_say_who_already_registered_and_how_many_days_ago_they_signed_up(): void
    {
        $this->travelTo(now()->setTime(10, 0));
        MarketingLead::factory()->create(['email' => 'nuevo@example.com', 'created_at' => now()->subDays(6)->setTime(23, 0)]);
        MarketingLead::factory()->create(['email' => 'cliente@example.com']);
        User::factory()->create(['email' => 'cliente@example.com']);

        $data = collect($this->getJson('/n8n/contactos', ['Authorization' => 'Bearer '.self::TOKEN])->assertOk()->json('data'))->keyBy('email');

        $this->assertFalse($data['nuevo@example.com']['is_user']);
        $this->assertSame(6, $data['nuevo@example.com']['days_since_created']);
        $this->assertTrue($data['cliente@example.com']['is_user']);
        $this->assertSame(0, $data['cliente@example.com']['days_since_created']);
    }

    public function test_n8n_gets_a_signed_social_image_url_that_renders_a_jpeg(): void
    {
        $headers = ['Authorization' => 'Bearer '.self::TOKEN];

        $this->postJson('/n8n/publicaciones/imagen', ['titulo' => 'Hola'])->assertUnauthorized();
        $this->postJson('/n8n/publicaciones/imagen', ['titulo' => ''], $headers)->assertUnprocessable();

        $url = $this->postJson('/n8n/publicaciones/imagen', [
            'titulo' => '¿Su término vence en vacancia judicial?',
            'subtitulo' => 'Del 20 de diciembre al 10 de enero los términos de días no corren.',
            'etiqueta' => 'Términos',
        ], $headers)
            ->assertOk()
            ->assertJsonPath('width', 1080)
            ->assertJsonPath('height', 1350)
            ->json('image_url');

        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $size = getimagesizefromstring($response->getContent());
        $this->assertSame([1080, 1350], [$size[0], $size[1]]);

        // Telegram e Instagram necesitan el tamano para descargar la imagen.
        $response->assertHeader('Content-Length', (string) strlen($response->getContent()));

        // Cambiar el texto invalida la firma: nadie puede crear imagenes con la marca.
        $this->get(str_replace('vacancia', 'otra', $url))->assertForbidden();
    }

    public function test_social_images_support_styles_and_the_story_format(): void
    {
        $headers = ['Authorization' => 'Bearer '.self::TOKEN];

        $this->postJson('/n8n/publicaciones/imagen', ['titulo' => 'Hola', 'estilo' => 'neon'], $headers)->assertUnprocessable();

        $url = $this->postJson('/n8n/publicaciones/imagen', ['titulo' => 'Términos en vacancia', 'estilo' => 'oscuro', 'formato' => 'historia'], $headers)
            ->assertOk()
            ->assertJsonPath('estilo', 'oscuro')
            ->assertJsonPath('formato', 'historia')
            ->assertJsonPath('height', 1920)
            ->json('image_url');

        $size = getimagesizefromstring($this->get($url)->assertOk()->getContent());
        $this->assertSame([1080, 1920], [$size[0], $size[1]]);
    }

    public function test_social_images_support_the_square_format_for_linkedin(): void
    {
        $headers = ['Authorization' => 'Bearer '.self::TOKEN];

        $url = $this->postJson('/n8n/publicaciones/imagen', [
            'titulo' => 'Cómo contar un término en días hábiles sin equivocarse con festivos ni vacancia judicial',
            'subtitulo' => 'Cinco pasos con el artículo 118 del Código General del Proceso y la Ley 2213 de 2022.',
            'etiqueta' => 'Minimanual',
            'estilo' => 'azul',
            'formato' => 'cuadrado',
        ], $headers)
            ->assertOk()
            ->assertJsonPath('formato', 'cuadrado')
            ->assertJsonPath('width', 1200)
            ->assertJsonPath('height', 1200)
            ->json('image_url');

        $size = getimagesizefromstring($this->get($url)->assertOk()->getContent());
        $this->assertSame([1200, 1200], [$size[0], $size[1]]);
    }

    public function test_n8n_status_reports_whether_social_images_are_available(): void
    {
        $this->getJson('/n8n/estado', ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertOk()
            ->assertJsonPath('social_images', true);
    }

    public function test_panel_reports_the_sign_up_conversion_only_right_after_registering(): void
    {
        $this->assertStringNotContainsString('"sign_up"', view('filament.analytics-head')->render());

        session()->flash('lw_signup', true);
        $html = view('filament.analytics-head')->render();

        $this->assertStringContainsString('gtag("event","sign_up",{method:"google"})', $html);
        $this->assertStringNotContainsString('CompleteRegistration', $html);

        config(['services.marketing.meta_pixel_id' => '1234567890']);
        $this->assertStringContainsString("fbq('track','CompleteRegistration')", view('filament.analytics-head')->render());
    }

    public function test_meta_pixel_is_only_loaded_when_configured(): void
    {
        $this->get(route('marketing.guides'))->assertDontSee('fbevents.js', false);

        config(['services.marketing.meta_pixel_id' => '1234567890']);
        $this->get(route('marketing.guides'))->assertSee('fbevents.js', false);
    }
}
