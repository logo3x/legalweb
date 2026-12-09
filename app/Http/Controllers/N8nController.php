<?php

namespace App\Http\Controllers;

use App\Models\Firm;
use App\Models\MarketingLead;
use App\Models\Prospect;
use App\Models\User;
use App\Services\SocialCardRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Consultas que n8n hace a LegalWeb (cabecera Authorization: Bearer N8N_API_TOKEN).
 *
 * Pensado para automatizaciones de marketing: bienvenida, reactivacion de
 * firmas inactivas y seguimiento de pruebas por vencer.
 */
class N8nController extends Controller
{
    public function status(Request $request): JsonResponse
    {
        $this->authorizeToken($request);

        return response()->json([
            'status' => 'ok',
            'app' => 'legalweb',
            'time' => now()->toIso8601String(),
            'social_images' => SocialCardRenderer::isAvailable(),
        ]);
    }

    /**
     * Crea la imagen de una publicacion (JPEG; 1080 x 1350 por defecto, o el formato pedido:
     * historia, o cuadrado para LinkedIn) y devuelve una URL publica firmada que vence en
     * 7 dias, para que Telegram e Instagram la descarguen.
     */
    public function socialImage(Request $request): JsonResponse
    {
        $this->authorizeToken($request);

        $data = $request->validate([
            'titulo' => ['required', 'string', 'max:140'],
            'subtitulo' => ['nullable', 'string', 'max:220'],
            'etiqueta' => ['nullable', 'string', 'max:24'],
            'estilo' => ['nullable', 'in:'.implode(',', array_keys(SocialCardRenderer::STYLES))],
            'formato' => ['nullable', 'in:'.implode(',', array_keys(SocialCardRenderer::FORMATS))],
        ]);

        abort_unless(SocialCardRenderer::isAvailable(), 503, 'El servidor no puede generar imagenes (falta GD con FreeType).');

        $style = $data['estilo'] ?? 'claro';
        $format = $data['formato'] ?? 'post';
        [$width, $height] = SocialCardRenderer::FORMATS[$format];

        $url = URL::temporarySignedRoute('social.image', now()->addDays(7), array_filter([
            't' => $data['titulo'],
            's' => $data['subtitulo'] ?? null,
            'e' => $data['etiqueta'] ?? null,
            'v' => $style !== 'claro' ? $style : null,
            'f' => $format !== 'post' ? $format : null,
        ], fn (?string $value): bool => filled($value)));

        return response()->json([
            'image_url' => $url,
            'estilo' => $style,
            'formato' => $format,
            'width' => $width,
            'height' => $height,
            'expires_at' => now()->addDays(7)->toIso8601String(),
        ]);
    }

    /**
     * Lista de firmas con metricas de uso.
     *
     * Filtros opcionales:
     *  - inactive_days=N   el administrador no inicia sesion hace N dias o mas
     *  - without_cases=1   firmas sin casos reales (sin contar los de ejemplo)
     *  - registered_days=N firmas registradas en los ultimos N dias
     *  - trial_ending_days=N prueba gratuita que vence en los proximos N dias
     *  - include_opted_out=1 incluye administradores que pidieron no recibir correos masivos
     */
    public function firms(Request $request): JsonResponse
    {
        $this->authorizeToken($request);

        $validated = $request->validate([
            'inactive_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'without_cases' => ['nullable', 'boolean'],
            'registered_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'trial_ending_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'include_opted_out' => ['nullable', 'boolean'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $firms = Firm::query()
            ->with(['activeSubscription.plan'])
            ->withCount(['legalCases as real_cases_count' => fn ($q) => $q->withoutGlobalScopes()->where('is_demo', false)->whereNull('deleted_at')])
            ->withMax(['legalCases as last_case_created_at' => fn ($q) => $q->withoutGlobalScopes()->where('is_demo', false)], 'created_at')
            ->when($validated['registered_days'] ?? null, fn ($q, $days) => $q->where('created_at', '>=', now()->subDays((int) $days)))
            ->when($request->boolean('without_cases'), fn ($q) => $q->whereDoesntHave('legalCases', fn ($c) => $c->withoutGlobalScopes()->where('is_demo', false)->whereNull('deleted_at')))
            ->when(isset($validated['trial_ending_days']), fn ($q) => $q->whereHas('activeSubscription', fn ($s) => $s
                ->whereNotNull('trial_ends_at')
                ->whereBetween('trial_ends_at', [now(), now()->addDays((int) $validated['trial_ending_days'])->endOfDay()])))
            ->orderByDesc('created_at')
            ->limit((int) ($validated['limit'] ?? 200))
            ->get();

        $admins = User::query()
            ->whereIn('firm_id', $firms->pluck('id'))
            ->whereIn('role', ['admin', 'superadmin'])
            ->orderBy('id')
            ->get()
            ->groupBy('firm_id')
            ->map(fn ($users) => $users->first());

        $inactiveDays = $validated['inactive_days'] ?? null;
        $includeOptedOut = $request->boolean('include_opted_out');

        $data = $firms
            ->map(function (Firm $firm) use ($admins): array {
                $admin = $admins->get($firm->id);
                $subscription = $firm->activeSubscription;

                return [
                    'id' => $firm->id,
                    'name' => $firm->name,
                    'email' => $firm->email,
                    'phone' => $firm->phone,
                    'city' => $firm->city,
                    'registered_at' => $firm->created_at?->toIso8601String(),
                    'onboarding_completed' => (bool) $firm->onboarding_completed,
                    'real_cases' => (int) $firm->real_cases_count,
                    'last_case_created_at' => $firm->last_case_created_at,
                    'plan' => $subscription?->plan?->name,
                    'subscription_status' => $subscription?->status,
                    'trial_ends_at' => $subscription?->trial_ends_at?->toDateString(),
                    'ends_at' => $subscription?->ends_at?->toDateString(),
                    'admin' => $admin ? [
                        'name' => $admin->name,
                        'email' => $admin->email,
                        'last_login_at' => $admin->last_login_at?->toIso8601String(),
                        'login_count' => (int) $admin->login_count,
                        'marketing_opt_out' => $admin->mass_email_opt_out_at !== null,
                        // Todo correo de seguimiento que n8n envie debe incluir este enlace de baja.
                        'unsubscribe_url' => URL::signedRoute('mass-email.unsubscribe', ['user' => $admin->id]),
                    ] : null,
                ];
            })
            ->filter(function (array $firm) use ($inactiveDays, $includeOptedOut): bool {
                if (! $includeOptedOut && ($firm['admin']['marketing_opt_out'] ?? false)) {
                    return false;
                }

                if ($inactiveDays) {
                    $lastLogin = $firm['admin']['last_login_at'] ?? null;

                    return ! $lastLogin || now()->diffInDays($lastLogin, true) >= $inactiveDays;
                }

                return true;
            })
            ->values();

        return response()->json(['count' => $data->count(), 'data' => $data]);
    }

    /**
     * Contactos de las herramientas publicas que siguen autorizando correos.
     * Cada uno trae su enlace de baja: todo correo que n8n les envie debe incluirlo.
     *
     * Filtros opcionales:
     *  - created_days=N  contactos nuevos de los ultimos N dias
     *  - limit=N         maximo de resultados (500 por defecto)
     */
    public function leads(Request $request): JsonResponse
    {
        $this->authorizeToken($request);

        $validated = $request->validate([
            'created_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $leads = MarketingLead::query()
            ->whereNull('unsubscribed_at')
            ->when($validated['created_days'] ?? null, fn ($q, $days) => $q->where('created_at', '>=', now()->subDays((int) $days)))
            ->latest()
            ->limit((int) ($validated['limit'] ?? 500))
            ->get();

        // Quien ya creo su cuenta en LegalWeb no debe recibir correos para que se registre.
        $registered = User::query()
            ->whereIn('email', $leads->pluck('email'))
            ->pluck('email')
            ->map(fn (string $email): string => mb_strtolower($email))
            ->flip();

        $leads = $leads
            ->map(fn (MarketingLead $lead): array => [
                'is_user' => $registered->has($lead->email),
                // Dias calendario desde que dejo su correo (0 = hoy), para programar los correos.
                'days_since_created' => (int) $lead->created_at->copy()->startOfDay()->diffInDays(today()),
                'id' => $lead->id,
                'email' => $lead->email,
                'name' => $lead->name,
                'source' => $lead->source,
                'uses_count' => $lead->uses_count,
                'consent_at' => $lead->consent_at?->toIso8601String(),
                'created_at' => $lead->created_at?->toIso8601String(),
                'last_used_at' => $lead->last_used_at?->toIso8601String(),
                'unsubscribe_url' => URL::signedRoute('lead.unsubscribe', ['lead' => $lead->id]),
            ]);

        return response()->json(['count' => $leads->count(), 'data' => $leads]);
    }

    /**
     * Plan de prospeccion del dia: prospectos nuevos para el primer mensaje y seguimientos que vencen hoy.
     *
     * Filtros opcionales: nuevos=N (5 por defecto), seguimientos=N (10 por defecto).
     */
    public function prospectPlan(Request $request): JsonResponse
    {
        $this->authorizeToken($request);

        $validated = $request->validate([
            'nuevos' => ['nullable', 'integer', 'min:0', 'max:50'],
            'seguimientos' => ['nullable', 'integer', 'min:0', 'max:50'],
        ]);

        $format = fn (Prospect $prospect): array => [
            'id' => $prospect->id,
            'name' => $prospect->name,
            'first_name' => str($prospect->name)->before(' ')->toString(),
            'type' => $prospect->type,
            'type_label' => Prospect::TYPES[$prospect->type] ?? $prospect->type,
            'is_institution' => $prospect->isInstitution(),
            'organization' => $prospect->organization,
            'city' => $prospect->city,
            'specialty' => $prospect->specialty,
            'channel' => $prospect->channel,
            'profile_url' => $prospect->profile_url,
            'email' => $prospect->email,
            'phone' => $prospect->phone,
            'notes' => $prospect->notes,
            'discount_code' => $prospect->discount_code,
            'contact_count' => $prospect->contact_count,
            'last_contacted_at' => $prospect->last_contacted_at?->toIso8601String(),
        ];

        $new = Prospect::readyForFirstContact()->oldest()->limit((int) ($validated['nuevos'] ?? 5))->get();
        $followUps = Prospect::dueForFollowUp()->orderBy('next_follow_up_at')->limit((int) ($validated['seguimientos'] ?? 10))->get();

        return response()->json([
            'nuevos' => $new->map($format)->values(),
            'seguimientos' => $followUps->map($format)->values(),
            'total' => $new->count() + $followUps->count(),
        ]);
    }

    /**
     * Registra que se envio un mensaje al prospecto y programa el siguiente seguimiento.
     */
    public function prospectContacted(Request $request, Prospect $prospect): JsonResponse
    {
        $this->authorizeToken($request);

        $days = (int) ($request->validate(['dias' => ['nullable', 'integer', 'min:1', 'max:60']])['dias'] ?? 5);
        $prospect->markContacted($days);

        return response()->json(['ok' => true, 'status' => $prospect->status, 'contact_count' => $prospect->contact_count, 'next_follow_up_at' => $prospect->next_follow_up_at?->toDateString()]);
    }

    /**
     * Pospone el contacto unos dias (por defecto, al dia siguiente).
     */
    public function prospectSnooze(Request $request, Prospect $prospect): JsonResponse
    {
        $this->authorizeToken($request);

        $days = (int) ($request->validate(['dias' => ['nullable', 'integer', 'min:1', 'max:60']])['dias'] ?? 1);
        $prospect->forceFill(['next_follow_up_at' => today()->addDays($days)])->save();

        return response()->json(['ok' => true, 'next_follow_up_at' => $prospect->next_follow_up_at->toDateString()]);
    }

    private function authorizeToken(Request $request): void
    {
        $token = (string) config('services.n8n.api_token');

        if (strlen($token) < 20 || ! hash_equals($token, (string) $request->bearerToken())) {
            abort(401, 'Token invalido');
        }
    }
}
