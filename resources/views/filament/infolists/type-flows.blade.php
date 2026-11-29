{{-- Flujos procesales de un tipo de proceso, cada uno con enlace para verlo paso a paso. --}}
@php
    $flows = $getRecord()->caseFlows()->withCount('steps')->orderBy('name')->get();
@endphp

@if ($flows->isEmpty())
    <p style="margin: 0; font-size: 14px; color: #475569;">Este tipo de proceso aún no tiene flujos.</p>
@else
    <div style="display: flex; flex-direction: column; gap: 8px;">
        @foreach ($flows as $flow)
            <a href="{{ \App\Filament\Resources\CaseFlows\CaseFlowResource::getUrl('view', ['record' => $flow]) }}"
               wire:navigate
               class="lw-type-flow">
                <span style="min-width: 0;">
                    <span style="display: block; font-size: 15px; font-weight: 600; color: #0F172A;">
                        {{ $flow->name }}
                        @unless ($flow->is_active)<span style="margin-left: 6px; font-size: 12px; font-weight: 600; color: #B45309;">Inactivo</span>@endunless
                    </span>
                    @if (filled($flow->description))
                        <span style="display: block; margin-top: 2px; font-size: 13px; color: #475569;">{{ $flow->description }}</span>
                    @endif
                </span>
                <span style="flex-shrink: 0; display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #1D4ED8; white-space: nowrap;">
                    {{ $flow->steps_count }} {{ $flow->steps_count === 1 ? 'paso' : 'pasos' }}
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </span>
            </a>
        @endforeach
    </div>
@endif

<style>
    .lw-type-flow { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 12px 14px; border: 1px solid #E2E8F0; border-radius: 10px; text-decoration: none; transition: border-color .15s ease, background-color .15s ease; }
    .lw-type-flow:hover { border-color: #93C5FD; background: #F8FAFC; }
    .lw-type-flow:focus-visible { outline: 2px solid #3A86FF; outline-offset: 2px; }
    @media (prefers-reduced-motion: reduce) { .lw-type-flow { transition: none; } }
</style>
