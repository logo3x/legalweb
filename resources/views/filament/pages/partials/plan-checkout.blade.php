{{-- Pago de un plan con Wompi: mensual o semestral, codigo de descuento opcional. --}}
@php
    $semesterSaving = max(0, $plan->price_monthly * 6 - $plan->price_yearly);
    $freeMonths = $plan->price_monthly > 0 ? intdiv($semesterSaving, (int) $plan->price_monthly) : 0;
@endphp
@if($isCurrent)
    <div style="text-align: center; padding: 12px; background: #ECFDF5; border-radius: 10px; font-size: 14px; font-weight: 600; color: #047857; margin-top: auto;">Plan activo</div>
@else
    <form method="POST" action="{{ route('wompi.checkout') }}" style="display: flex; flex-direction: column; gap: 8px; margin-top: auto; padding-top: 18px;">
        @csrf
        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
        <fieldset class="lw-cycle">
            <legend class="lw-sr-only">Forma de pago del plan {{ $plan->name }}</legend>
            <label>
                <input type="radio" name="billing_cycle" value="monthly" checked>
                <span class="lw-cycle-name">Mensual</span>
                <span class="lw-cycle-price">{{ $money($plan->price_monthly) }}</span>
            </label>
            <label>
                <input type="radio" name="billing_cycle" value="biannual">
                <span class="lw-cycle-name">6 meses</span>
                <span class="lw-cycle-price">{{ $money($plan->price_yearly) }}</span>
                @if($freeMonths >= 1)
                    <span class="lw-cycle-save">{{ $freeMonths === 1 ? '1 mes gratis' : $freeMonths.' meses gratis' }}</span>
                @elseif($semesterSaving > 0)
                    <span class="lw-cycle-save">Ahorra {{ $money($semesterSaving) }}</span>
                @endif
            </label>
        </fieldset>
        <details class="lw-coupon">
            <summary>Tengo un código de descuento</summary>
            <input type="text" name="discount_code" placeholder="EJEMPLO20" oninput="this.value = this.value.toUpperCase()"
                aria-label="Código de descuento"
                style="margin-top: 6px; width: 100%; padding: 10px 12px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 14px; text-transform: uppercase;">
        </details>
        <button type="submit" class="lw-buy {{ $isRecommended ? 'is-primary' : '' }}">
            {{ $tier === 'paid' ? 'Cambiar a '.$plan->name : 'Elegir '.$plan->name }}
        </button>
    </form>
@endif
