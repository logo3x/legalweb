{{-- Una actuacion del proceso en el portal del cliente. --}}
@php
    $type = $eventTypes[$event->event_type] ?? ['bg' => '#F1F5F9', 'color' => '#334155', 'label' => ucfirst((string) $event->event_type)];
    $description = $event->description && ! str_contains($event->description, 'Sincronizado') ? trim($event->description) : null;
@endphp
<li class="pt-event">
    <div class="pt-date" aria-hidden="true">
        <span class="pt-date__day">{{ $event->event_date->format('d') }}</span>
        <span class="pt-date__rest">{{ $event->event_date->translatedFormat('M Y') }}</span>
    </div>
    <div style="min-width: 0; flex: 1;">
        <span class="pt-event__type" style="background: {{ $type['bg'] }}; color: {{ $type['color'] }};">{{ $type['label'] }}</span>
        @if($event->is_milestone)
            <span class="pt-event__milestone">Hito importante</span>
        @endif
        <p class="pt-event__title">
            <span class="pt-sr-only" style="position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0);">{{ $event->event_date->translatedFormat('j \d\e F \d\e Y') }}: </span>{{ $event->title }}
        </p>
        @if($description)
            @if(mb_strlen($description) > 220)
                <details class="pt-long">
                    <summary>
                        <span class="pt-event__desc pt-long__preview">{{ \Illuminate\Support\Str::limit($description, 220) }}</span>
                        <span class="pt-long__toggle"><span class="pt-long__closed">Leer completo</span><span class="pt-long__open">Ocultar texto completo</span></span>
                    </summary>
                    <p class="pt-event__desc">{{ $description }}</p>
                </details>
            @else
                <p class="pt-event__desc">{{ $description }}</p>
            @endif
        @endif
    </div>
</li>
