@extends('layouts.marketing', [
    'title' => 'Guías para abogados litigantes en Colombia',
    'description' => 'Guías prácticas para abogados: consulta de procesos en la Rama Judicial y SAMAI, conteo de términos judiciales y vigilancia de procesos.',
])

@section('content')
    <div class="mk-narrow">
        <nav class="mk-crumbs" aria-label="Ruta"><a href="/">Inicio</a> › Guías</nav>
        <h1>Guías para el día a día del litigio</h1>
        <p style="font-size: 19px; margin: 0 0 2em;">Consulta de procesos, términos y vigilancia judicial, explicados paso a paso y con la norma a la mano.</p>

        <ul style="list-style: none; padding: 0; margin: 0; display: grid; gap: 14px;">
            @foreach($guides as $slug => $guide)
                <li style="border: 1px solid var(--line); border-radius: var(--radius); padding: 20px 22px;">
                    <h2 style="font-size: 1.2rem; margin: 0 0 6px;">
                        <a href="{{ route('marketing.guide', $slug) }}" style="color: var(--ink); text-decoration: none;">{{ $guide['title'] }}</a>
                    </h2>
                    <p style="margin: 0 0 8px;">{{ $guide['summary'] }}</p>
                    <p style="margin: 0; font-size: 14px; color: var(--muted);">Lectura de {{ $guide['minutes'] }} minutos · <a href="{{ route('marketing.guide', $slug) }}">Leer la guía<span class="sr-only" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);">: {{ $guide['title'] }}</span></a></p>
                </li>
            @endforeach
        </ul>

        <section class="mk-cta" aria-labelledby="cta-calc">
            <h2 id="cta-calc" style="font-size: 1.3rem;">Calcule un término en segundos</h2>
            <p>Escriba la fecha de notificación y los días hábiles: la calculadora descuenta fines de semana, festivos y vacancia judicial.</p>
            <a href="{{ route('marketing.calculator') }}" class="mk-btn mk-btn--light">Abrir la calculadora de términos</a>
        </section>
    </div>
@endsection
