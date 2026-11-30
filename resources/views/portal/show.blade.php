@extends('layouts.portal')

@section('title', 'Caso ' . $case->case_number)

@section('content')
    <style>
        /* Portal del cliente: lectura en el celular primero, contraste AA y objetivos tactiles de 44 px. */
        .pt { --navy: #1E3A5F; --ink: #0F172A; --text: #334155; --muted: #475569; --soft: #64748B; --line: #E2E8F0; --blue: #2563EB; --green: #047857; --amber-bg: #FFFBEB; --amber-line: #FCD34D; --amber-ink: #78350F; color: var(--text); font-size: 15px; line-height: 1.55; }
        .pt h1, .pt h2, .pt h3 { color: var(--navy); margin: 0; text-wrap: balance; }
        .pt-card { background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: 22px; margin-bottom: 16px; }
        .pt-card > h2 { font-size: 17px; font-weight: 700; margin-bottom: 4px; }
        .pt-card > .pt-sub { margin: 0 0 16px; font-size: 14px; color: var(--muted); }
        .pt-head { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px 24px; }
        .pt-head h1 { font-size: 21px; font-weight: 700; line-height: 1.3; overflow-wrap: anywhere; }
        .pt-meta { margin-top: 6px; font-size: 14px; color: var(--muted); }
        .pt-meta strong { color: var(--ink); font-weight: 600; }
        .pt-pill { display: inline-block; padding: 3px 12px; border-radius: 999px; font-size: 13px; font-weight: 600; white-space: nowrap; vertical-align: middle; }
        .pt-lawyer { font-size: 14px; color: var(--muted); text-align: right; }
        .pt-lawyer strong { display: block; color: var(--navy); font-size: 15px; }

        .pt-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; margin-bottom: 16px; }
        .pt-stat { background: #fff; border: 1px solid var(--line); border-radius: 12px; padding: 16px 18px; }
        .pt-stat__label { margin: 0 0 4px; font-size: 13px; font-weight: 600; color: var(--muted); }
        .pt-stat__value { margin: 0; font-size: 16px; font-weight: 600; color: var(--ink); line-height: 1.35; }
        .pt-stat__note { margin: 4px 0 0; font-size: 13px; color: var(--soft); }
        .pt-stat--action { background: var(--amber-bg); border-color: var(--amber-line); }
        .pt-stat--action .pt-stat__value { color: var(--amber-ink); }

        .pt-alert { border-radius: 12px; padding: 12px 16px; margin-bottom: 16px; font-size: 14px; font-weight: 500; }
        .pt-alert--ok { background: #ECFDF5; border: 1px solid #6EE7B7; color: #065F46; }
        .pt-alert--error { background: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B; }

        .pt-todo { background: var(--amber-bg); border: 2px solid var(--amber-line); }
        .pt-todo > h2 { color: var(--amber-ink); }
        .pt-doc { background: #fff; border: 1px solid #FDE68A; border-radius: 12px; padding: 16px; margin-bottom: 12px; }
        .pt-doc__name { margin: 0; font-size: 15px; font-weight: 600; color: var(--ink); }
        .pt-doc__desc { margin: 4px 0 0; font-size: 14px; color: var(--muted); }
        .pt-doc__facts { display: flex; flex-wrap: wrap; gap: 4px 16px; margin-top: 8px; font-size: 13px; color: var(--muted); }
        .pt-doc__facts strong { color: var(--text); }
        .pt-late { color: #B91C1C !important; font-weight: 600; }
        .pt-tag-ok { display: inline-block; margin-left: 6px; padding: 2px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 600; background: #D1FAE5; color: #065F46; vertical-align: middle; }
        .pt-form { margin-top: 14px; padding-top: 14px; border-top: 1px solid #FEF3C7; }
        .pt-form label { display: block; margin-bottom: 6px; font-size: 14px; font-weight: 600; color: var(--ink); }
        .pt-form__row { display: flex; flex-wrap: wrap; gap: 8px; }
        .pt-input { flex: 1 1 220px; min-height: 44px; padding: 10px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 15px; color: var(--ink); background: #fff; }
        .pt-input:focus { outline: 3px solid rgba(37, 99, 235, .35); outline-offset: 1px; border-color: var(--blue); }
        .pt-input[aria-invalid="true"] { border-color: #DC2626; }
        .pt-field-error { margin: 6px 0 0; font-size: 13.5px; color: #B91C1C; }
        .pt-help { margin: 6px 0 0; font-size: 13px; color: var(--muted); }
        .pt-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 44px; padding: 10px 18px; border-radius: 10px; font-size: 15px; font-weight: 600; cursor: pointer; text-decoration: none; transition: background-color .15s ease, border-color .15s ease; }
        .pt-btn--primary { background: var(--navy); color: #fff; border: 1px solid var(--navy); }
        .pt-btn--primary:hover { background: #16304F; }
        .pt-btn--ghost { background: #fff; color: var(--green); border: 1px solid #A7F3D0; }
        .pt-btn--ghost:hover { background: #ECFDF5; }
        .pt-btn:focus-visible, .pt a:focus-visible, .pt summary:focus-visible { outline: 3px solid rgba(37, 99, 235, .45); outline-offset: 2px; }
        .pt-ready { margin-top: 10px; }

        .pt-events { list-style: none; margin: 0; padding: 0; }
        .pt-event { display: flex; gap: 14px; padding: 14px 0; border-top: 1px solid #F1F5F9; }
        .pt-event:first-child { border-top: 0; padding-top: 0; }
        .pt-date { flex-shrink: 0; width: 52px; text-align: center; }
        .pt-date__day { display: block; font-size: 20px; font-weight: 700; color: var(--navy); line-height: 1.1; }
        .pt-date__rest { display: block; font-size: 12.5px; color: var(--muted); }
        .pt-event__type { display: inline-block; margin-bottom: 4px; padding: 2px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 600; }
        .pt-event__milestone { margin-left: 6px; font-size: 12.5px; font-weight: 600; color: #92400E; }
        .pt-event__title { margin: 0; font-size: 15px; font-weight: 600; color: var(--ink); overflow-wrap: anywhere; }
        .pt-event__desc { margin: 4px 0 0; font-size: 14px; color: var(--muted); overflow-wrap: anywhere; white-space: pre-line; }
        .pt-more summary { display: inline-flex; align-items: center; min-height: 44px; font-size: 14.5px; font-weight: 600; color: var(--blue); cursor: pointer; list-style: none; }
        .pt-more summary::-webkit-details-marker { display: none; }
        .pt-more[open] summary .pt-more__closed, .pt-more:not([open]) summary .pt-more__open { display: none; }
        .pt-long__preview { display: block; }
        .pt-long summary { display: block; cursor: pointer; list-style: none; }
        .pt-long summary::-webkit-details-marker { display: none; }
        .pt-long__toggle { display: inline-flex; align-items: center; min-height: 44px; font-size: 14.5px; font-weight: 600; color: var(--blue); }
        .pt-long[open] .pt-long__preview, .pt-long[open] .pt-long__closed, .pt-long:not([open]) .pt-long__open { display: none; }

        .pt-progress { height: 10px; background: #F1F5F9; border-radius: 999px; overflow: hidden; margin: 8px 0 18px; }
        .pt-progress > span { display: block; height: 100%; background: var(--green); border-radius: 999px; }
        .pt-steps { list-style: none; margin: 0; padding: 0; }
        .pt-step { position: relative; display: flex; gap: 14px; padding-bottom: 14px; }
        .pt-step:last-child { padding-bottom: 0; }
        .pt-step:not(:last-child)::before { content: ''; position: absolute; left: 13px; top: 30px; bottom: 2px; width: 2px; background: var(--line); }
        .pt-step.is-done:not(:last-child)::before { background: #6EE7B7; }
        .pt-dot { flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 999px; font-size: 12.5px; font-weight: 700; background: #F1F5F9; color: var(--muted); border: 1px solid var(--line); }
        .pt-step.is-done .pt-dot { background: var(--green); color: #fff; border-color: var(--green); }
        .pt-step.is-current .pt-dot { background: #FEF3C7; color: var(--amber-ink); border: 2px solid #F59E0B; }
        .pt-step.is-skipped .pt-dot { background: #F1F5F9; color: var(--soft); }
        .pt-step__name { margin: 3px 0 0; font-size: 15px; font-weight: 600; color: var(--ink); }
        .pt-step.is-pending .pt-step__name { font-weight: 500; color: var(--muted); }
        .pt-step__note { margin: 2px 0 0; font-size: 13.5px; color: var(--muted); }
        .pt-step__now { display: inline-block; margin-left: 6px; padding: 1px 9px; border-radius: 999px; background: #FEF3C7; color: var(--amber-ink); font-size: 12.5px; font-weight: 600; vertical-align: middle; }

        .pt-docrow { display: flex; gap: 12px; padding: 12px 0; border-top: 1px solid #F1F5F9; }
        .pt-docrow:first-of-type { border-top: 0; padding-top: 0; }
        .pt-docrow__name { margin: 0; font-size: 15px; font-weight: 600; color: var(--ink); }
        .pt-docrow__meta { margin: 2px 0 0; font-size: 13.5px; color: var(--muted); }

        .pt-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px 24px; margin: 0; }
        .pt-facts dt { font-size: 13px; font-weight: 600; color: var(--muted); }
        .pt-facts dd { margin: 2px 0 0; font-size: 15px; color: var(--ink); overflow-wrap: anywhere; }

        .pt-contact { text-align: center; }
        .pt-contact p { margin: 0 0 12px; font-size: 15px; color: var(--muted); }

        .pt-modal-backdrop { position: fixed; inset: 0; z-index: 50; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(15, 31, 51, .92); }
        .pt-modal { width: 100%; max-width: 500px; max-height: calc(100vh - 32px); overflow-y: auto; background: #fff; border-radius: 16px; padding: 28px; }
        .pt-modal h2 { font-size: 20px; font-weight: 700; text-align: center; }
        .pt-modal ul { margin: 10px 0; padding-left: 20px; font-size: 14.5px; list-style: disc; }
        .pt-modal li { margin-bottom: 8px; }
        .pt-modal a { color: var(--blue); text-decoration: underline; }

        @media (max-width: 600px) {
            .pt-card { padding: 18px 16px; }
            .pt-lawyer { text-align: left; }
            .pt-form__row .pt-btn { flex: 1 1 100%; }
        }
        @media (prefers-reduced-motion: reduce) { .pt-btn { transition: none; } }
    </style>

    @php
        $statusConfig = [
            'abierto' => ['bg' => '#DBEAFE', 'color' => '#1E40AF', 'label' => 'Abierto'],
            'en_progreso' => ['bg' => '#FEF3C7', 'color' => '#92400E', 'label' => 'En curso'],
            'en_espera' => ['bg' => '#F1F5F9', 'color' => '#334155', 'label' => 'En espera'],
            'cerrado' => ['bg' => '#D1FAE5', 'color' => '#065F46', 'label' => 'Cerrado'],
            'archivado' => ['bg' => '#F1F5F9', 'color' => '#334155', 'label' => 'Archivado'],
        ];
        $sc = $statusConfig[$case->status] ?? ['bg' => '#F1F5F9', 'color' => '#334155', 'label' => ucfirst((string) $case->status)];

        $pendingClient = $case->documents->where('responsible', 'cliente')->whereIn('status', ['pendiente', 'solicitado', 'en_tramite']);
        $pendingToSend = $pendingClient->where('status', '!=', 'en_tramite');

        $steps = $case->flowProgress->sortBy('flowStep.order')->values();
        $currentStep = $steps->firstWhere('status', 'en_progreso') ?? $steps->firstWhere('status', 'pendiente');
        $currentStepNumber = $currentStep ? $steps->search(fn ($p) => $p->is($currentStep)) + 1 : null;
        $totalSteps = $steps->count();
        $completedSteps = $steps->where('status', 'completado')->count();
        $percentage = $totalSteps > 0 ? (int) round(($completedSteps / $totalSteps) * 100) : 0;

        $lastEvent = $case->events->first();
        $events = $case->events->take(30);

        $eventTypes = [
            'audiencia' => ['bg' => '#FEF3C7', 'color' => '#92400E', 'label' => 'Audiencia'],
            'sentencia' => ['bg' => '#D1FAE5', 'color' => '#065F46', 'label' => 'Sentencia'],
            'notificacion' => ['bg' => '#DBEAFE', 'color' => '#1E40AF', 'label' => 'Notificación'],
            'actuacion' => ['bg' => '#F1F5F9', 'color' => '#334155', 'label' => 'Actuación'],
            'memorial' => ['bg' => '#E0E7FF', 'color' => '#3730A3', 'label' => 'Memorial'],
            'auto' => ['bg' => '#EDE9FE', 'color' => '#5B21B6', 'label' => 'Auto'],
        ];
    @endphp

    <div class="pt">
        {{-- Aceptacion de terminos (primera visita de esta sesion) --}}
        @unless($hasAccepted)
            <div class="pt-modal-backdrop">
                <div class="pt-modal" role="dialog" aria-modal="true" aria-labelledby="pt-terms-title">
                    <h2 id="pt-terms-title">Antes de ver su caso</h2>
                    <p style="margin: 4px 0 16px; text-align: center; font-size: 14px; color: var(--muted);">{{ $case->client->full_name }}</p>

                    <p style="margin: 0; font-size: 14.5px;">Al entrar a este portal, usted acepta que:</p>
                    <ul>
                        <li>La información es <strong>confidencial</strong> y está protegida por el secreto profesional entre usted y su abogado.</li>
                        <li>Autoriza el tratamiento de sus datos personales según la <strong>Ley 1581 de 2012</strong>.</li>
                        <li>El estado y los avances son <strong>informativos</strong>; ante cualquier duda, su abogado tiene la última palabra.</li>
                        <li>No compartirá este enlace con otras personas.</li>
                        <li>Cada ingreso queda registrado (fecha e IP) por seguridad.</li>
                    </ul>
                    <p style="margin: 0 0 18px; font-size: 14px;">
                        <a href="{{ route('portal.terms', ['ref' => $portalToken]) }}" target="_blank" rel="noopener">Términos y condiciones</a>
                        ·
                        <a href="{{ route('portal.privacy', ['ref' => $portalToken]) }}" target="_blank" rel="noopener">Política de privacidad</a>
                    </p>

                    <form action="{{ route('portal.accept', $case->portal_token) }}" method="POST">
                        @csrf
                        <button type="submit" class="pt-btn pt-btn--primary" style="width: 100%;" autofocus>Acepto y quiero ver mi caso</button>
                    </form>
                </div>
            </div>
        @endunless

        @if($hasAccepted)
            {{-- Encabezado del caso --}}
            <section class="pt-card" aria-labelledby="pt-case-title">
                <div class="pt-head">
                    <div style="flex: 1 1 320px; min-width: 0;">
                        <h1 id="pt-case-title">
                            {{ $case->title }}
                            <span class="pt-pill" style="background: {{ $sc['bg'] }}; color: {{ $sc['color'] }};">{{ $sc['label'] }}</span>
                        </h1>
                        <p class="pt-meta">
                            @if($case->external_case_number)
                                Radicado <strong>{{ $case->external_case_number }}</strong> ·
                            @endif
                            Caso {{ $case->case_number }}
                            @if($case->caseType) · {{ $case->caseType->name }} @endif
                        </p>
                    </div>
                    <div class="pt-lawyer">
                        <strong>{{ $case->user->name }}</strong>
                        Su abogado{{ $case->user->firm ? ' · '.$case->user->firm->name : '' }}
                    </div>
                </div>
            </section>

            @if(session('doc_success'))
                <div class="pt-alert pt-alert--ok" role="status">{{ session('doc_success') }}</div>
            @endif
            @if($errors->any())
                <div class="pt-alert pt-alert--error" role="alert">No pudimos guardar el enlace. Revise el mensaje debajo del documento.</div>
            @endif

            {{-- Resumen: en que va su proceso --}}
            <section class="pt-summary" aria-label="Resumen de su proceso">
                <div class="pt-stat">
                    <p class="pt-stat__label">Etapa actual</p>
                    @if($currentStep)
                        <p class="pt-stat__value">{{ $currentStep->flowStep->name }}</p>
                        <p class="pt-stat__note">Etapa {{ $currentStepNumber }} de {{ $totalSteps }}</p>
                    @elseif($totalSteps > 0)
                        <p class="pt-stat__value">Todas las etapas cumplidas</p>
                    @else
                        <p class="pt-stat__value">{{ $sc['label'] }}</p>
                        <p class="pt-stat__note">Su abogado le informará cada avance.</p>
                    @endif
                </div>
                <div class="pt-stat">
                    <p class="pt-stat__label">Última novedad</p>
                    @if($lastEvent)
                        <p class="pt-stat__value">{{ \Illuminate\Support\Str::limit($lastEvent->title, 70) }}</p>
                        <p class="pt-stat__note">{{ $lastEvent->event_date->translatedFormat('j \d\e F \d\e Y') }}</p>
                    @else
                        <p class="pt-stat__value">Aún no hay actuaciones</p>
                    @endif
                </div>
                <div @class(['pt-stat', 'pt-stat--action' => $pendingToSend->isNotEmpty()])>
                    <p class="pt-stat__label">Lo que necesitamos de usted</p>
                    @if($pendingToSend->isNotEmpty())
                        <p class="pt-stat__value">{{ $pendingToSend->count() === 1 ? '1 documento' : $pendingToSend->count().' documentos' }}</p>
                        <p class="pt-stat__note"><a href="#pt-todo" style="color: var(--amber-ink); font-weight: 600;">Ver cuáles</a></p>
                    @elseif($pendingClient->isNotEmpty())
                        <p class="pt-stat__value">Ya avisó que tiene {{ $pendingClient->count() === 1 ? 'su documento' : 'sus '.$pendingClient->count().' documentos' }}</p>
                        <p class="pt-stat__note"><a href="#pt-todo" style="color: var(--blue); font-weight: 600;">Enviar el enlace</a> si puede, o entréguelo a su abogado.</p>
                    @else
                        <p class="pt-stat__value">Nada por ahora</p>
                        <p class="pt-stat__note">Le avisaremos si hace falta algo.</p>
                    @endif
                </div>
            </section>

            {{-- Documentos que el cliente debe aportar (lo unico que le pide una accion) --}}
            @if($pendingClient->isNotEmpty())
                <section class="pt-card pt-todo" id="pt-todo" aria-labelledby="pt-todo-title">
                    <h2 id="pt-todo-title">Documentos que debe aportar</h2>
                    <p class="pt-sub" style="color: var(--amber-ink);">Suba cada archivo a Google Drive, OneDrive o similar, copie el enlace (con permiso para que su abogado lo vea) y péguelo aquí. Si prefiere, solo avise que ya lo tiene.</p>

                    @foreach($pendingClient as $doc)
                        @php $fieldId = 'pt-link-'.$doc->id; $hasError = $errors->has('external_url') && (int) old('document_id') === $doc->id; @endphp
                        <div class="pt-doc">
                            <p class="pt-doc__name">
                                {{ $doc->name }}
                                @if($doc->status === 'en_tramite')
                                    <span class="pt-tag-ok">Ya avisó que lo tiene listo</span>
                                @endif
                            </p>
                            @if($doc->description)
                                <p class="pt-doc__desc">{{ $doc->description }}</p>
                            @endif
                            @if($doc->entity || $doc->due_date)
                                <div class="pt-doc__facts">
                                    @if($doc->entity)
                                        <span><strong>Dónde conseguirlo:</strong> {{ $doc->entity }}</span>
                                    @endif
                                    @if($doc->due_date)
                                        <span @class(['pt-late' => $doc->due_date->isPast()])><strong>Antes del:</strong> {{ $doc->due_date->format('d/m/Y') }}{{ $doc->due_date->isPast() ? ' (vencido)' : '' }}</span>
                                    @endif
                                </div>
                            @endif

                            <form class="pt-form" action="{{ route('portal.document.link', ['token' => $portalToken, 'document' => $doc->id]) }}" method="POST">
                                @csrf
                                <input type="hidden" name="document_id" value="{{ $doc->id }}">
                                <label for="{{ $fieldId }}">Enlace del archivo</label>
                                <div class="pt-form__row">
                                    <input type="url" id="{{ $fieldId }}" name="external_url" class="pt-input" inputmode="url" autocomplete="off"
                                           placeholder="https://drive.google.com/…" required
                                           value="{{ $hasError ? old('external_url') : '' }}"
                                           @if($hasError) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @endif>
                                    <button type="submit" class="pt-btn pt-btn--primary">Enviar enlace</button>
                                </div>
                                @if($hasError)
                                    <p class="pt-field-error" id="{{ $fieldId }}-error">{{ $errors->first('external_url') }}</p>
                                @endif
                            </form>

                            @if($doc->status !== 'en_tramite')
                                <form class="pt-ready" action="{{ route('portal.document.ready', ['token' => $portalToken, 'document' => $doc->id]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="pt-btn pt-btn--ghost">
                                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        Ya lo tengo listo (sin enviar enlace)
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </section>
            @endif

            {{-- Actuaciones del proceso --}}
            <section class="pt-card" aria-labelledby="pt-events-title">
                <h2 id="pt-events-title">Novedades del proceso</h2>
                <p class="pt-sub">Lo que ha pasado en su proceso, de lo más reciente a lo más antiguo.</p>

                @if($events->isEmpty())
                    <p style="margin: 0; font-size: 15px; color: var(--muted);">Todavía no hay actuaciones registradas. Le avisaremos cuando el juzgado publique novedades.</p>
                @else
                    <ol class="pt-events">
                        @foreach($events->take(8) as $event)
                            @include('portal.partials.event', ['event' => $event, 'eventTypes' => $eventTypes])
                        @endforeach
                    </ol>
                    @if($events->count() > 8)
                        <details class="pt-more">
                            <summary>
                                <span class="pt-more__closed">Ver {{ $events->count() - 8 }} novedades anteriores</span>
                                <span class="pt-more__open">Ocultar novedades anteriores</span>
                            </summary>
                            <ol class="pt-events" start="9">
                                @foreach($events->slice(8) as $event)
                                    @include('portal.partials.event', ['event' => $event, 'eventTypes' => $eventTypes])
                                @endforeach
                            </ol>
                        </details>
                    @endif
                @endif
            </section>

            {{-- Etapas del proceso --}}
            @if($totalSteps > 0)
                <section class="pt-card" aria-labelledby="pt-steps-title">
                    <h2 id="pt-steps-title">Etapas del proceso</h2>
                    <p class="pt-sub">{{ $case->caseFlow?->name }} · {{ $completedSteps }} de {{ $totalSteps }} etapas cumplidas</p>
                    <div class="pt-progress" role="progressbar" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100" aria-label="Avance del proceso">
                        <span style="width: {{ max(2, $percentage) }}%;"></span>
                    </div>

                    <ol class="pt-steps">
                        @foreach($steps as $progress)
                            @php
                                $state = match ($progress->status) {
                                    'completado' => 'is-done',
                                    'en_progreso' => 'is-current',
                                    'omitido' => 'is-skipped',
                                    default => $progress->is($currentStep) ? 'is-current' : 'is-pending',
                                };
                            @endphp
                            <li class="pt-step {{ $state }}">
                                <span class="pt-dot" aria-hidden="true">
                                    @if($state === 'is-done')
                                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    @else
                                        {{ $loop->iteration }}
                                    @endif
                                </span>
                                <div>
                                    <p class="pt-step__name">
                                        {{ $progress->flowStep->name }}
                                        @if($state === 'is-current')<span class="pt-step__now">Aquí va su proceso</span>@endif
                                    </p>
                                    <p class="pt-step__note">
                                        @switch($state)
                                            @case('is-done') Cumplida{{ $progress->completed_at ? ' el '.$progress->completed_at->format('d/m/Y') : '' }} @break
                                            @case('is-skipped') No aplica en su caso @break
                                            @case('is-current') {{ $progress->status === 'en_progreso' ? 'En curso' : 'Es la siguiente' }} @break
                                            @default Pendiente
                                        @endswitch
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            {{-- Otros documentos del caso --}}
            @php
                $otherDocs = $case->documents->reject(fn ($d) => $d->responsible === 'cliente' && in_array($d->status, ['pendiente', 'solicitado', 'en_tramite']));
                $docStatus = [
                    'pendiente' => 'Pendiente',
                    'solicitado' => 'Solicitado',
                    'en_tramite' => 'En trámite',
                    'recibido' => 'Recibido',
                    'no_aplica' => 'No aplica',
                ];
                $responsibleLabels = [
                    'cliente' => 'usted',
                    'abogado' => 'su abogado',
                    'firma' => 'la firma',
                    'contraparte' => 'la contraparte',
                    'juzgado' => 'el juzgado',
                ];
            @endphp
            @if($otherDocs->isNotEmpty())
                <section class="pt-card" aria-labelledby="pt-docs-title">
                    <h2 id="pt-docs-title">Documentos del proceso</h2>
                    <p class="pt-sub">{{ $case->documents->where('status', 'recibido')->count() }} de {{ $case->documents->count() }} documentos recibidos.</p>
                    @foreach($otherDocs as $doc)
                        <div class="pt-docrow">
                            <span class="pt-dot" aria-hidden="true" style="{{ $doc->status === 'recibido' ? 'background: var(--green); color: #fff; border-color: var(--green);' : '' }}">
                                @if($doc->status === 'recibido')
                                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                @else
                                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3"/></svg>
                                @endif
                            </span>
                            <div style="min-width: 0;">
                                <p class="pt-docrow__name">{{ $doc->name }}</p>
                                <p class="pt-docrow__meta">
                                    {{ $docStatus[$doc->status] ?? 'Pendiente' }}
                                    @if($doc->status === 'recibido' && $doc->received_at) el {{ $doc->received_at->format('d/m/Y') }} @endif
                                    @if(isset($responsibleLabels[$doc->responsible ?? ''])) · lo aporta {{ $responsibleLabels[$doc->responsible] }} @endif
                                    @if($doc->entity) · {{ $doc->entity }} @endif
                                </p>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endif

            {{-- Datos del proceso --}}
            <section class="pt-card" aria-labelledby="pt-facts-title">
                <h2 id="pt-facts-title" style="margin-bottom: 14px;">Datos del proceso</h2>
                <dl class="pt-facts">
                    <div><dt>Juzgado</dt><dd>{{ $case->court ?: 'Aún sin asignar' }}</dd></div>
                    @if($case->judge)<div><dt>Juez</dt><dd>{{ $case->judge }}</dd></div>@endif
                    @if($case->started_at)<div><dt>Inicio</dt><dd>{{ $case->started_at->format('d/m/Y') }}</dd></div>@endif
                    <div><dt>Sus datos</dt><dd>{{ $case->client->full_name }} · {{ $case->client->document_type }} {{ $case->client->document_number }}</dd></div>
                </dl>
            </section>

            {{-- Contacto --}}
            <section class="pt-card pt-contact" aria-labelledby="pt-contact-title">
                <h2 id="pt-contact-title" style="margin-bottom: 6px;">¿Tiene preguntas sobre su caso?</h2>
                <p>Escríbale a su abogado, {{ $case->user->name }}@if($case->user->email) (<span style="overflow-wrap: anywhere;">{{ $case->user->email }}</span>)@endif.</p>
                @if($case->user->email)
                    <a class="pt-btn pt-btn--primary" href="mailto:{{ $case->user->email }}?subject={{ rawurlencode('Consulta sobre el caso '.($case->external_case_number ?: $case->case_number)) }}">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        Escribir a mi abogado
                    </a>
                @endif
            </section>
        @endif
    </div>
@endsection
