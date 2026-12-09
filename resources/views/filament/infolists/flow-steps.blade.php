{{-- Pasos de un flujo procesal, en orden, como una linea de tiempo. --}}
@php $steps = $getRecord()->steps()->get(); @endphp

@if ($steps->isEmpty())
    <p style="margin: 0; font-size: 14px; color: #475569;">Este flujo aún no tiene pasos.</p>
@else
    <ol class="lw-flow-steps">
        @foreach ($steps as $step)
            <li>
                <span class="lw-flow-steps__num" aria-hidden="true">{{ $loop->iteration }}</span>
                <div class="lw-flow-steps__body">
                    <p class="lw-flow-steps__name">
                        {{ $step->name }}
                        @unless ($step->is_required)
                            <span class="lw-flow-steps__tag">Opcional</span>
                        @endunless
                    </p>
                    <p class="lw-flow-steps__term">
                        {{ $step->days_limit ? 'Plazo: '.$step->days_limit.' '.($step->days_limit === 1 ? 'día hábil' : 'días hábiles') : 'Sin plazo fijo' }}
                    </p>
                    @if (filled($step->description))
                        <p class="lw-flow-steps__desc">{{ $step->description }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
    <p style="margin: 14px 0 0; font-size: 12.5px; color: #64748B;">Los plazos corren en días hábiles del calendario judicial desde que el abogado inicia el paso en el caso. Confirme siempre el término con la norma y la notificación.</p>
@endif

<style>
    .lw-flow-steps { list-style: none; margin: 0; padding: 0; }
    .lw-flow-steps li { position: relative; display: flex; gap: 14px; padding-bottom: 18px; }
    .lw-flow-steps li:last-child { padding-bottom: 0; }
    .lw-flow-steps li:not(:last-child)::before { content: ''; position: absolute; left: 14px; top: 30px; bottom: 0; width: 2px; background: #E2E8F0; }
    .lw-flow-steps__num { flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 999px; background: #EFF6FF; color: #1E3A5F; font-size: 13px; font-weight: 700; border: 1px solid #BFDBFE; }
    .lw-flow-steps__body { min-width: 0; padding-top: 4px; }
    .lw-flow-steps__name { margin: 0; font-size: 15px; font-weight: 600; color: #0F172A; }
    .lw-flow-steps__tag { margin-left: 6px; padding: 2px 8px; border-radius: 999px; background: #F1F5F9; color: #475569; font-size: 11.5px; font-weight: 600; vertical-align: middle; }
    .lw-flow-steps__term { margin: 2px 0 0; font-size: 13px; font-weight: 500; color: #047857; }
    .lw-flow-steps__desc { margin: 4px 0 0; font-size: 13.5px; line-height: 1.55; color: #475569; max-width: 75ch; }
    .dark .lw-flow-steps__name { color: #F1F5F9; }
    .dark .lw-flow-steps__desc { color: #CBD5E1; }
    .dark .lw-flow-steps li:not(:last-child)::before { background: #334155; }
</style>
