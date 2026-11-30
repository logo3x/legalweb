<?php

use App\Http\Middleware\CaptureReferralCode;
use App\Http\Middleware\EnforceSubscriptionStatus;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        // Guarda el codigo de invitacion (?ref=) para el programa de referidos.
        $middleware->web(append: [CaptureReferralCode::class]);
        // Sin token CSRF: el webhook de Wompi se autentica con su firma (WompiController), la
        // baja de un clic de Gmail/Yahoo llega sin sesion (protegida por la URL firmada) y n8n
        // se autentica con su token Bearer, sin cookies.
        $middleware->preventRequestForgery(except: ['wompi/webhook', 'correos/baja/*', 'correos/baja-contacto/*', 'n8n/*']);
        // No existe la ruta "login" de Laravel: el inicio de sesion es el de Filament.
        $middleware->redirectGuestsTo('/admin/login');
        $middleware->alias([
            'subscription.status' => EnforceSubscriptionStatus::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
