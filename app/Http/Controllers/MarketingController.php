<?php

namespace App\Http\Controllers;

use App\Models\MarketingLead;
use App\Notifications\TermCalculatorResultNotification;
use App\Services\JudicialCalendarService;
use App\Services\N8nWebhook;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Paginas publicas para atraer abogados: guias, calculadora de terminos y sitemap.
 */
class MarketingController extends Controller
{
    public const CALCULATOR_SOURCE = 'calculadora-terminos';

    public function guides(): View
    {
        return view('marketing.guides-index', ['guides' => config('guides')]);
    }

    public function guide(string $slug): View
    {
        $guides = config('guides');
        abort_unless(isset($guides[$slug]) && view()->exists("marketing.guides.{$slug}"), 404);

        $related = collect($guides)->except($slug)->take(3)->all();

        return view("marketing.guides.{$slug}", [
            'slug' => $slug,
            'guide' => $guides[$slug],
            'related' => $related,
        ]);
    }

    public function calculator(Request $request, JudicialCalendarService $calendar): View
    {
        $validator = $this->calculatorValidator($request);
        $input = $request->filled('fecha') && $validator->passes()
            ? ['fecha' => $request->string('fecha')->toString(), 'dias' => $request->integer('dias'), 'modo' => $request->input('modo', 'estado')]
            : null;

        return view('marketing.calculator', [
            'input' => $input,
            'calculatorErrors' => $request->filled('fecha') ? $validator->errors() : null,
            'result' => $input ? $this->calculate($calendar, $input) : null,
            'consentText' => MarketingLead::CONSENT_TEXT,
        ]);
    }

    /**
     * Envia el resultado al correo de quien lo pide y lo guarda como contacto (con autorizacion).
     */
    public function sendCalculation(Request $request, JudicialCalendarService $calendar): RedirectResponse
    {
        $data = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
            'dias' => ['required', 'integer', 'min:1', 'max:365'],
            'modo' => ['required', 'in:estado,mensaje_datos'],
            'nombre' => ['nullable', 'string', 'max:120'],
            'correo' => ['required', 'email', 'max:190'],
            'autorizo' => ['accepted'],
            'sitio_web' => ['prohibited'],
        ], [
            'correo.required' => 'Escriba su correo para enviarle el resultado.',
            'correo.email' => 'Revise el correo: no parece válido.',
            'autorizo.accepted' => 'Para enviarle el resultado necesitamos su autorización.',
        ]);

        $input = ['fecha' => $data['fecha'], 'dias' => (int) $data['dias'], 'modo' => $data['modo']];
        $back = route('marketing.calculator', $input);

        $lead = MarketingLead::firstOrNew(['email' => mb_strtolower(trim($data['correo']))]);
        $isNew = ! $lead->exists;
        $lead->fill([
            'name' => filled($data['nombre'] ?? null) ? trim($data['nombre']) : $lead->name,
            'source' => $lead->source ?? self::CALCULATOR_SOURCE,
            'consent_at' => now(),
            'consent_text' => MarketingLead::CONSENT_TEXT,
            'ip_address' => $request->ip(),
            'uses_count' => $isNew ? 1 : $lead->uses_count + 1,
            'last_used_at' => now(),
            // Volver a autorizar reactiva los envios.
            'unsubscribed_at' => null,
        ])->save();

        try {
            $lead->notify(new TermCalculatorResultNotification($this->calculate($calendar, $input), $back));
        } catch (\Throwable $e) {
            Log::warning('Calculadora: no se pudo enviar el resultado: '.$e->getMessage(), ['lead_id' => $lead->id]);
        }

        if ($isNew) {
            app(N8nWebhook::class)->dispatch('lead.created', [
                'lead' => [
                    'id' => $lead->id,
                    'name' => $lead->name,
                    'email' => $lead->email,
                    'source' => $lead->source,
                    'consent_at' => $lead->consent_at->toIso8601String(),
                ],
            ]);
        }

        return redirect($back)->with('sent_to', $lead->email);
    }

    public function sitemap(): Response
    {
        $guides = config('guides');
        $lastGuideUpdate = collect($guides)->max('updated');

        $urls = [
            ['loc' => url('/'), 'lastmod' => null],
            ['loc' => route('marketing.calculator'), 'lastmod' => null],
            ['loc' => route('marketing.guides'), 'lastmod' => $lastGuideUpdate],
        ];

        foreach ($guides as $slug => $guide) {
            $urls[] = ['loc' => route('marketing.guide', $slug), 'lastmod' => $guide['updated']];
        }

        return response()
            ->view('marketing.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * La calculadora usa GET (el resultado se puede compartir con el enlace), asi que los errores
     * se muestran en la misma pagina en lugar de redirigir.
     */
    private function calculatorValidator(Request $request): ValidatorContract
    {
        return Validator::make($request->query(), [
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
            'dias' => ['required', 'integer', 'min:1', 'max:365'],
            'modo' => ['nullable', 'in:estado,mensaje_datos'],
        ], [
            'fecha.required' => 'Elija la fecha de notificación.',
            'fecha.date_format' => 'Elija una fecha válida.',
            'fecha.after_or_equal' => 'Elija una fecha desde el año 2000.',
            'fecha.before_or_equal' => 'Elija una fecha anterior al año 2101.',
            'dias.required' => 'Escriba cuántos días hábiles tiene el término.',
            'dias.integer' => 'Escriba el número de días sin decimales.',
            'dias.min' => 'El término debe ser de al menos 1 día.',
            'dias.max' => 'La calculadora cuenta hasta 365 días hábiles.',
            'modo.in' => 'Elija cómo se notificó la providencia.',
        ]);
    }

    /**
     * Vencimiento de un termino en dias habiles (art. 118 CGP). Con notificacion personal por
     * mensaje de datos (art. 8 Ley 2213 de 2022), la notificacion se entiende hecha dos dias
     * habiles despues del envio y el termino corre desde el dia siguiente.
     *
     * @param  array{fecha: string, dias: int, modo: string}  $input
     * @return array{start: Carbon, notified: Carbon, first_day: Carbon, deadline: Carbon, days: int, mode: string, skipped: array<int, array{date: string, reason: string}>}
     */
    private function calculate(JudicialCalendarService $calendar, array $input): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $input['fecha'])->startOfDay();
        $skipped = [];
        $notified = $start->copy();

        if ($input['modo'] === 'mensaje_datos') {
            $notification = $calendar->calculateDeadline($start, 2);
            $notified = $notification['deadline']->copy();
            $skipped = $notification['skipped_days'];
        }

        $term = $calendar->calculateDeadline($notified, $input['dias']);

        $firstDay = $notified->copy()->addDay();
        while (! $calendar->isBusinessDay($firstDay)) {
            $firstDay->addDay();
        }

        return [
            'start' => $start,
            'notified' => $notified,
            'first_day' => $firstDay,
            'deadline' => $term['deadline']->copy(),
            'days' => $input['dias'],
            'mode' => $input['modo'],
            'skipped' => array_merge($skipped, $term['skipped_days']),
        ];
    }
}
