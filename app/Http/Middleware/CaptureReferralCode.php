<?php

namespace App\Http\Middleware;

use App\Services\ReferralProgram;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guarda el codigo de invitacion (?ref=CODIGO) por 60 dias, para reconocer al colega que
 * invito aunque la persona se registre otro dia. Solo guarda el codigo: se valida al registrarse.
 */
class CaptureReferralCode
{
    public function handle(Request $request, Closure $next): Response
    {
        $code = strtoupper(trim((string) $request->query('ref', '')));

        if ($request->isMethod('GET') && preg_match(ReferralProgram::CODE_PATTERN, $code)) {
            Cookie::queue(ReferralProgram::COOKIE, $code, 60 * 24 * 60);
        }

        return $next($request);
    }
}
