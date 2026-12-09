<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CalendarFeed;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Enlace privado del calendario (.ics). Google Calendar, Outlook y el celular lo consultan
 * sin sesion; el token identifica al usuario y se puede cambiar desde Recordatorios.
 */
class CalendarFeedController extends Controller
{
    public function __invoke(string $token, CalendarFeed $feed): Response
    {
        $user = User::query()->where('calendar_token', $token)->first();

        // Sin firma o en pausa por el plan: no entra al panel, tampoco recibe el calendario.
        abort_if(! $user || ! $user->firm_id || $user->access_paused_at, 404);

        // Solo mientras se arma: asi el calendario respeta los mismos permisos del panel, sin abrir sesion.
        Auth::setUser($user);

        try {
            $ics = $feed->build($user);
        } finally {
            Auth::forgetUser();
        }

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="legalweb.ics"',
            'Cache-Control' => 'private, max-age=900',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
