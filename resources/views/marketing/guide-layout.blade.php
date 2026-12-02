@extends('layouts.marketing', [
    'title' => $guide['title'],
    'description' => $guide['description'],
    'canonical' => route('marketing.guide', $slug),
    'ogType' => 'article',
])

@push('head')
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $guide['title'],
        'description' => $guide['description'],
        'datePublished' => $guide['published'],
        'dateModified' => $guide['updated'],
        'inLanguage' => 'es-CO',
        'mainEntityOfPage' => route('marketing.guide', $slug),
        'author' => ['@type' => 'Organization', 'name' => 'LegalWeb', 'url' => url('/')],
        'publisher' => ['@type' => 'Organization', 'name' => 'LegalWeb', 'logo' => ['@type' => 'ImageObject', 'url' => url('/images/logo.svg')]],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
    <article class="mk-narrow">
        <nav class="mk-crumbs" aria-label="Ruta"><a href="/">Inicio</a> › <a href="{{ route('marketing.guides') }}">Guías</a></nav>
        <h1>{{ $guide['title'] }}</h1>
        <p class="mk-meta">
            Actualizada el {{ \Carbon\Carbon::parse($guide['updated'])->locale('es')->translatedFormat('j \d\e F \d\e Y') }} · Lectura de {{ $guide['minutes'] }} minutos
        </p>

        <div class="mk-prose">
            @yield('article')
        </div>

        <section class="mk-cta" aria-labelledby="cta-guide">
            <h2 id="cta-guide" style="font-size: 1.3rem;">Deje que LegalWeb revise sus procesos por usted</h2>
            <p>Importe el radicado y LegalWeb consulta la Rama Judicial cada noche, le avisa por correo de cada actuación nueva y cuenta los términos en días hábiles. Sus procesos de SAMAI quedan en el mismo lugar. Puede empezar gratis, sin tarjeta.</p>
            <a href="{{ route('auth.google') }}" class="mk-btn mk-btn--light">Probar LegalWeb gratis</a>
        </section>

        <aside class="mk-related" aria-labelledby="related-title">
            <h2 id="related-title" style="font-size: 1.1rem; margin-top: 0;">Otras guías</h2>
            <ul>
                @foreach($related as $relatedSlug => $relatedGuide)
                    <li><a href="{{ route('marketing.guide', $relatedSlug) }}">{{ $relatedGuide['title'] }}</a></li>
                @endforeach
                <li><a href="{{ route('marketing.calculator') }}">Calculadora de términos judiciales</a></li>
            </ul>
        </aside>
    </article>
@endsection
