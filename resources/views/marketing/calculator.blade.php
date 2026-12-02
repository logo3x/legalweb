@extends('layouts.marketing', [
    'title' => 'Calculadora de términos judiciales en días hábiles (Colombia)',
    'description' => 'Calcule gratis el vencimiento de un término judicial en días hábiles: descuenta fines de semana, festivos de Colombia, vacancia judicial y Semana Santa. Incluye la notificación por mensaje de datos de la Ley 2213 de 2022.',
    'canonical' => route('marketing.calculator'),
])

@php
    $longDate = fn (\Carbon\Carbon $day): string => $day->locale('es')->translatedFormat('l j \d\e F \d\e Y');
    $old = fn (string $key, $default = null) => old($key, request()->query($key, $default));
    $mode = $old('modo', 'estado');
    $fieldError = fn (string $key): ?string => $errors->first($key) ?: $calculatorErrors?->first($key);
@endphp

@push('head')
    <meta name="robots" content="{{ request()->query() ? 'noindex, follow' : 'index, follow' }}">
    <style>
        .calc { display: grid; gap: 28px; grid-template-columns: minmax(0, 1fr); margin-bottom: 8px; }
        @media (min-width: 900px) { .calc { grid-template-columns: minmax(0, 5fr) minmax(0, 6fr); align-items: start; } }
        .calc-card { border: 1px solid var(--line); border-radius: 16px; padding: 24px; background: var(--white); }
        .calc-field { margin-bottom: 20px; }
        .calc-field label, .calc-field legend { display: block; font-weight: 600; color: var(--ink); margin-bottom: 6px; font-size: 16px; }
        .calc-field .hint { font-size: 14px; color: var(--muted); margin: 4px 0 0; }
        .calc-input { width: 100%; min-height: 48px; padding: 10px 14px; border: 1px solid #94A3B8; border-radius: 10px; font: 400 17px/1.3 Inter, sans-serif; color: var(--ink); background: #fff; }
        .calc-input[aria-invalid="true"] { border-color: var(--red-700); }
        .calc-error { color: var(--red-700); font-size: 15px; margin: 6px 0 0; }
        fieldset.calc-field { border: 0; padding: 0; margin: 0 0 20px; }
        .calc-option { display: flex; gap: 12px; align-items: flex-start; border: 1px solid var(--line); border-radius: 10px; padding: 12px 14px; margin-top: 8px; cursor: pointer; min-height: 44px; }
        .calc-option input { margin-top: 4px; width: 18px; height: 18px; flex: none; }
        .calc-option span { font-size: 16px; }
        .calc-option small { display: block; color: var(--muted); font-size: 14px; }
        .calc-option:has(input:checked) { border-color: var(--blue); background: #F0F6FF; }
        .calc-result__label { font-size: 15px; color: var(--muted); margin: 0; }
        .calc-result__date { font-family: Poppins, Inter, sans-serif; font-size: clamp(1.5rem, 3.4vw, 2rem); color: var(--navy); line-height: 1.2; margin: 4px 0 18px; }
        .calc-steps { list-style: none; padding: 0; margin: 0 0 18px; border-top: 1px solid var(--line-soft); }
        .calc-steps li { display: flex; justify-content: space-between; gap: 16px; padding: 10px 0; border-bottom: 1px solid var(--line-soft); font-size: 16px; }
        .calc-steps li span:last-child { text-align: right; color: var(--ink); font-weight: 600; }
        .calc-skipped summary { cursor: pointer; font-weight: 600; color: var(--blue-700); min-height: 44px; display: flex; align-items: center; }
        .calc-skipped ul { list-style: none; padding: 0; margin: 6px 0 0; max-height: 280px; overflow: auto; font-size: 15px; }
        .calc-skipped li { display: flex; justify-content: space-between; gap: 12px; padding: 6px 0; border-bottom: 1px dashed var(--line); }
        .calc-success { background: var(--green-50); color: var(--green-700); border: 1px solid #A7F3D0; border-radius: 10px; padding: 12px 14px; margin-bottom: 16px; font-size: 16px; }
        .calc-check { display: flex; gap: 10px; align-items: flex-start; font-size: 14px; color: var(--body); }
        .calc-check input { width: 18px; height: 18px; margin-top: 3px; flex: none; }
        .calc-hp { position: absolute; left: -10000px; width: 1px; height: 1px; overflow: hidden; }
    </style>
@endpush

@section('content')
    <div class="mk-wrap">
        <nav class="mk-crumbs" aria-label="Ruta"><a href="/">Inicio</a> › Herramientas</nav>
        <h1 style="max-width: 820px;">Calculadora de términos judiciales en días hábiles</h1>
        <p style="font-size: 19px; max-width: 760px; margin: 0 0 28px;">Escriba la fecha de notificación y los días del término. La calculadora descuenta fines de semana, festivos de Colombia, la vacancia judicial del 20 de diciembre al 10 de enero y la Semana Santa.</p>

        <div class="calc">
            <form method="GET" action="{{ route('marketing.calculator') }}" class="calc-card" novalidate>
                <div class="calc-field">
                    <label for="fecha">Fecha de notificación</label>
                    <input class="calc-input" type="date" id="fecha" name="fecha" required value="{{ $old('fecha') }}"
                        @if($fieldError('fecha')) aria-invalid="true" aria-describedby="fecha-error" @else aria-describedby="fecha-hint" @endif>
                    @if($fieldError('fecha'))
                        <p class="calc-error" id="fecha-error">{{ $fieldError('fecha') }}</p>
                    @else
                        <p class="hint" id="fecha-hint">Si fue por mensaje de datos, la fecha en que se envió el correo.</p>
                    @endif
                </div>

                <div class="calc-field">
                    <label for="dias">Días hábiles del término</label>
                    <input class="calc-input" type="number" id="dias" name="dias" min="1" max="365" inputmode="numeric" required value="{{ $old('dias') }}" style="max-width: 180px;"
                        @if($fieldError('dias')) aria-invalid="true" aria-describedby="dias-error" @endif>
                    @if($fieldError('dias'))
                        <p class="calc-error" id="dias-error">{{ $fieldError('dias') }}</p>
                    @endif
                </div>

                <fieldset class="calc-field">
                    <legend>¿Cómo se notificó?</legend>
                    <label class="calc-option">
                        <input type="radio" name="modo" value="estado" @checked($mode !== 'mensaje_datos')>
                        <span>Por estado u otra notificación<small>El término corre desde el día hábil siguiente.</small></span>
                    </label>
                    <label class="calc-option">
                        <input type="radio" name="modo" value="mensaje_datos" @checked($mode === 'mensaje_datos')>
                        <span>Personal por mensaje de datos (Ley 2213)<small>Se suman dos días hábiles al envío antes de empezar a contar.</small></span>
                    </label>
                    @if($fieldError('modo'))
                        <p class="calc-error">{{ $fieldError('modo') }}</p>
                    @endif
                </fieldset>

                <button type="submit" class="mk-btn mk-btn--primary" style="width: 100%;">Calcular vencimiento</button>
            </form>

            <section class="calc-card" aria-live="polite" aria-labelledby="resultado">
                @if($result)
                    <h2 id="resultado" style="margin: 0 0 12px; font-size: 1.25rem;">Resultado</h2>
                    <p class="calc-result__label">Último día para actuar</p>
                    <p class="calc-result__date">{{ ucfirst($longDate($result['deadline'])) }}</p>

                    <ul class="calc-steps">
                        @if($result['mode'] === 'mensaje_datos')
                            <li><span>Mensaje de datos enviado</span><span>{{ $result['start']->format('d/m/Y') }}</span></li>
                            <li><span>Notificación surtida (art. 8, Ley 2213)</span><span>{{ $result['notified']->format('d/m/Y') }}</span></li>
                        @else
                            <li><span>Notificación</span><span>{{ $result['notified']->format('d/m/Y') }}</span></li>
                        @endif
                        <li><span>Primer día del término</span><span>{{ $result['first_day']->format('d/m/Y') }}</span></li>
                        <li><span>Días hábiles contados</span><span>{{ $result['days'] }}</span></li>
                        <li><span>Vence</span><span>{{ $result['deadline']->format('d/m/Y') }}</span></li>
                    </ul>

                    @if(count($result['skipped']))
                        <details class="calc-skipped">
                            <summary>Ver los {{ count($result['skipped']) }} días que no se contaron</summary>
                            <ul>
                                @foreach($result['skipped'] as $day)
                                    <li><span>{{ \Carbon\Carbon::parse($day['date'])->locale('es')->translatedFormat('D j M Y') }}</span><span>{{ $day['reason'] }}</span></li>
                                @endforeach
                            </ul>
                        </details>
                    @endif

                    <p style="font-size: 14px; color: var(--muted); margin: 16px 0 0;">Cálculo orientativo. Tampoco corren los días en que el despacho permanezca cerrado (art. 118 del CGP): verifique cierres extraordinarios y el régimen de vacaciones del despacho.</p>

                    <hr style="border: 0; border-top: 1px solid var(--line); margin: 22px 0;">

                    <h3 style="margin-top: 0;">Recibir este resultado por correo</h3>
                    @if(session('sent_to'))
                        <p class="calc-success" role="status">Listo. Enviamos el resultado a {{ session('sent_to') }}.</p>
                    @endif
                    <form method="POST" action="{{ route('marketing.calculator.send') }}" novalidate>
                        @csrf
                        <input type="hidden" name="fecha" value="{{ $result['start']->format('Y-m-d') }}">
                        <input type="hidden" name="dias" value="{{ $result['days'] }}">
                        <input type="hidden" name="modo" value="{{ $result['mode'] }}">
                        <div class="calc-hp" aria-hidden="true">
                            <label for="sitio_web">No llene este campo</label>
                            <input type="text" id="sitio_web" name="sitio_web" tabindex="-1" autocomplete="off">
                        </div>
                        <div class="calc-field">
                            <label for="nombre">Nombre <span style="font-weight: 400; color: var(--muted);">(opcional)</span></label>
                            <input class="calc-input" type="text" id="nombre" name="nombre" autocomplete="name" maxlength="120" value="{{ old('nombre') }}">
                        </div>
                        <div class="calc-field">
                            <label for="correo">Correo electrónico</label>
                            <input class="calc-input" type="email" id="correo" name="correo" autocomplete="email" required value="{{ old('correo') }}"
                                @if($errors->has('correo')) aria-invalid="true" aria-describedby="correo-error" @endif>
                            @error('correo')<p class="calc-error" id="correo-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="calc-field">
                            <label class="calc-check" for="autorizo" style="font-weight: 400;">
                                <input type="checkbox" id="autorizo" name="autorizo" value="1" @checked(old('autorizo')) required
                                    @if($errors->has('autorizo')) aria-invalid="true" aria-describedby="autorizo-error" @endif>
                                <span>{{ $consentText }} <a href="/portal/privacidad" target="_blank" rel="noopener">Ver la Política de privacidad</a>.</span>
                            </label>
                            @error('autorizo')<p class="calc-error" id="autorizo-error">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="mk-btn mk-btn--ghost">Enviarme el resultado</button>
                    </form>
                @else
                    <h2 id="resultado" style="margin: 0 0 12px; font-size: 1.25rem;">Así se cuenta</h2>
                    <ul style="margin: 0 0 16px; padding-left: 1.2em;">
                        <li>El término empieza el día hábil siguiente a la notificación (art. 118 del CGP).</li>
                        <li>No cuentan sábados, domingos, festivos, vacancia judicial ni Semana Santa.</li>
                        <li>Con notificación personal por mensaje de datos, la notificación se entiende surtida dos días hábiles después del envío (art. 8, Ley 2213 de 2022).</li>
                    </ul>
                    <p style="margin: 0;">¿Quiere el detalle con ejemplos? Lea <a href="{{ route('marketing.guide', 'como-contar-terminos-judiciales') }}">cómo contar términos judiciales</a>.</p>
                @endif
            </section>
        </div>

        <section class="mk-cta" aria-labelledby="cta-calc" style="max-width: 1120px;">
            <h2 id="cta-calc" style="font-size: 1.3rem;">¿Lleva muchos procesos? Que los términos se cuenten solos</h2>
            <p>LegalWeb vigila sus procesos en la Rama Judicial cada noche, le avisa de cada actuación nueva y le recuerda los vencimientos. Sus procesos de SAMAI quedan en el mismo lugar. Puede empezar gratis, sin tarjeta.</p>
            <a href="{{ route('auth.google') }}" class="mk-btn mk-btn--light">Probar LegalWeb gratis</a>
        </section>
    </div>
@endsection
