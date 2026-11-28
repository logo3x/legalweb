<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usuarios que quedaron fuera del cupo del plan de su firma (por ejemplo, al pasar de Profesional
 * a Gratuito): no se borran, quedan en pausa hasta que el administrador mejore el plan.
 * Se cierra la sesion y en la pantalla de acceso se explica por que.
 */
class EnsureUserAccessNotPaused
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->access_paused_at === null || $user->role === 'superadmin') {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->flash('lw_access_paused', true);

        return redirect()->route('filament.admin.auth.login');
    }
}
