<x-filament-panels::page>
    @php
        $url = $this->getReferralUrl();
        $stats = $this->getStats();
        $message = $this->getShareMessage();
        $discount = \App\Services\ReferralProgram::DISCOUNT_PERCENT;
        $maxMonths = \App\Services\ReferralProgram::MAX_MONTHS_PER_YEAR;
    @endphp

    <style>
        .lw-ref { display: grid; gap: 20px; max-width: 920px; }
        .lw-ref-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 14px; padding: 22px; }
        .dark .lw-ref-card { background: rgb(255 255 255 / .04); border-color: rgb(255 255 255 / .1); }
        .lw-ref h2 { font-size: 17px; font-weight: 700; color: #1E3A5F; margin: 0 0 6px; }
        .dark .lw-ref h2 { color: #E2E8F0; }
        .lw-ref p { margin: 0; color: #475569; font-size: 15px; line-height: 1.6; }
        .dark .lw-ref p { color: #CBD5E1; }
        .lw-ref-link { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 14px; }
        .lw-ref-link input { flex: 1 1 260px; min-height: 44px; padding: 10px 14px; border: 1px solid #94A3B8; border-radius: 10px; font-size: 15px; color: #0F172A; background: #F8FAFC; }
        .lw-ref-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 44px; padding: 10px 18px; border-radius: 10px; font-weight: 600; font-size: 14px; text-decoration: none; cursor: pointer; border: 1px solid transparent; }
        .lw-ref-btn--primary { background: #1E3A5F; color: #fff; }
        .lw-ref-btn--ghost { background: #fff; color: #1E3A5F; border-color: #CBD5E1; }
        .lw-ref-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; }
        .lw-ref-stat { border: 1px solid #E2E8F0; border-radius: 12px; padding: 14px 16px; }
        .dark .lw-ref-stat { border-color: rgb(255 255 255 / .1); }
        .lw-ref-stat strong { display: block; font-size: 26px; color: #1E3A5F; line-height: 1.2; }
        .dark .lw-ref-stat strong { color: #E2E8F0; }
        .lw-ref-stat span { font-size: 14px; color: #475569; }
        .dark .lw-ref-stat span { color: #CBD5E1; }
        .lw-ref-steps { list-style: none; padding: 0; margin: 14px 0 0; display: grid; gap: 12px; }
        .lw-ref-steps li { display: flex; gap: 12px; align-items: flex-start; font-size: 15px; color: #334155; line-height: 1.55; }
        .dark .lw-ref-steps li { color: #CBD5E1; }
        .lw-ref-steps b { flex: none; width: 28px; height: 28px; border-radius: 50%; background: #E8F0FE; color: #1D4ED8; display: inline-flex; align-items: center; justify-content: center; font-size: 14px; }
        .lw-ref-terms { list-style: disc; margin: 10px 0 0; padding-left: 1.2em; color: #475569; font-size: 14px; line-height: 1.6; }
        .dark .lw-ref-terms { color: #CBD5E1; }
    </style>

    <div class="lw-ref">
        <section class="lw-ref-card" aria-labelledby="ref-link-title">
            <h2 id="ref-link-title">Su enlace de invitación</h2>
            <p>Compártalo con colegas. Ellos tienen <strong>{{ $discount }} % de descuento en su primer pago</strong> y usted gana <strong>1 mes gratis</strong> cuando lo hacen.</p>

            <div class="lw-ref-link" x-data="{ copied: false }">
                <label for="ref-url" style="position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap;">Enlace de invitación</label>
                <input id="ref-url" type="text" readonly value="{{ $url }}" x-on:focus="$el.select()">
                <button type="button" class="lw-ref-btn lw-ref-btn--primary"
                    x-on:click="navigator.clipboard.writeText(@js($url)); copied = true; setTimeout(() => copied = false, 2500)">
                    <span x-show="! copied">Copiar enlace</span>
                    <span x-show="copied" x-cloak>¡Copiado!</span>
                </button>
                <a class="lw-ref-btn lw-ref-btn--ghost" target="_blank" rel="noopener"
                    href="https://wa.me/?text={{ rawurlencode($message) }}">Enviar por WhatsApp</a>
                <a class="lw-ref-btn lw-ref-btn--ghost"
                    href="mailto:?subject={{ rawurlencode('Le recomiendo LegalWeb') }}&body={{ rawurlencode($message) }}">Enviar por correo</a>
            </div>
        </section>

        <section aria-label="Sus resultados" class="lw-ref-stats">
            <div class="lw-ref-stat"><strong>{{ $stats['registered'] }}</strong><span>colegas se registraron con su enlace</span></div>
            <div class="lw-ref-stat"><strong>{{ $stats['paid'] }}</strong><span>ya hicieron su primer pago</span></div>
            <div class="lw-ref-stat"><strong>{{ $stats['months_earned'] }}</strong><span>{{ $stats['months_earned'] === 1 ? 'mes gratis ganado' : 'meses gratis ganados' }}</span></div>
            @if($stats['months_banked'] > 0)
                <div class="lw-ref-stat"><strong>{{ $stats['months_banked'] }}</strong><span>{{ $stats['months_banked'] === 1 ? 'mes guardado' : 'meses guardados' }}: se suman a su próximo pago</span></div>
            @endif
        </section>

        <section class="lw-ref-card" aria-labelledby="ref-how-title">
            <h2 id="ref-how-title">Cómo funciona</h2>
            <ol class="lw-ref-steps">
                <li><b>1</b><span>Su colega abre su enlace y crea su cuenta con Google. Queda asociado a usted durante 60 días desde que abrió el enlace.</span></li>
                <li><b>2</b><span>Cuando elige un plan, el sistema le aplica {{ $discount }} % de descuento en su primer pago, sin códigos.</span></li>
                <li><b>3</b><span>Apenas se aprueba ese pago, usted gana 1 mes gratis. Si ya tiene un plan de pago, se suma a la fecha de vencimiento. Si aún no paga, lo guardamos y se suma a su próximo pago. Le avisamos por correo y en la campanita.</span></li>
            </ol>

            <h2 style="margin-top: 22px;">Condiciones</h2>
            <ul class="lw-ref-terms">
                <li>El premio se gana una sola vez por cada firma invitada, con su primer pago aprobado.</li>
                <li>Máximo {{ $maxMonths }} meses gratis por firma en 12 meses.</li>
                <li>El descuento del invitado no se suma a otros códigos: se aplica el mayor.</li>
                <li>El enlace solo funciona con firmas nuevas; no aplica a colaboradores que se unen a su propia firma.</li>
                <li>LegalWeb puede anular premios obtenidos con cuentas falsas o pagos revertidos.</li>
            </ul>
        </section>
    </div>
</x-filament-panels::page>
