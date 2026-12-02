<x-filament-panels::page>

    @php
        $allPlans = $this->getPlans();
        $limits = auth()->user()->firm?->planLimits();
        $tier = $limits?->tier() ?? 'unmanaged';
        $currentPlan = $limits?->plan();

        $freePlan = $allPlans->firstWhere('price_monthly', 0);
        $paidPlans = $allPlans->where('price_monthly', '>', 0)->sortBy('price_monthly')->values();

        // Los planes para equipos grandes (Firma) van aparte, en una fila, para no saturar la comparacion.
        $teamPlans = $paidPlans->filter(fn ($plan) => (int) $plan->max_users > 3)->values();
        $gridPlans = $paidPlans->reject(fn ($plan) => (int) $plan->max_users > 3)->values();

        $money = fn (int $value): string => '$'.number_format($value, 0, ',', '.');

        // Para quien es cada plan (corto); si el plan es nuevo, se usa su descripcion.
        $planFor = fn ($plan): string => [
            'Básico' => 'Para el abogado que empieza o lleva pocos procesos.',
            'Individual' => 'Para el abogado litigante independiente.',
            'Profesional' => 'Para quien lleva muchos procesos o trabaja con apoyo.',
            'Firma' => 'Para equipos: todo lo de Profesional, con permisos por caso para cada abogado.',
        ][$plan->name] ?? ($plan->description ?: 'Para abogados independientes y equipos pequeños.');

        // Solo lo que cambia entre planes; lo que tienen todos va una vez, debajo.
        $planFeatures = function ($plan): array {
            $features = [
                [true, $plan->max_cases && $plan->max_cases < 9999 ? $plan->max_cases.' procesos vigilados cada día' : 'Todos sus procesos vigilados, sin límite'],
                [true, (int) $plan->max_users === 1 ? 'Solo usted (sin colaboradores)' : 'Usted + '.($plan->max_users - 1).' abogados colaboradores'],
                [true, $plan->ai_monthly_limit ? $plan->ai_monthly_limit.' consultas de IA al mes' : 'Asistente IA sin límite'],
            ];

            if ($plan->has_portal) {
                $features[] = [true, 'Portal del cliente, reportes PDF y facturación'];
            }

            if ($plan->has_whatsapp && \App\Services\WhatsAppService::isEnabled()) {
                $features[] = [true, 'Avisos por WhatsApp'];
            }

            return $features;
        };

        // Recomendado segun cuantos procesos activos tiene la firma (Basico hasta 20, Individual hasta 80...).
        $firmForPlans = auth()->user()->firm;
        $recommendedName = $firmForPlans ? \App\Services\CaseMonitoring::for($firmForPlans)->recommendedPlanName() : null;
        if (! $paidPlans->contains('name', $recommendedName)) {
            $recommendedName = $gridPlans->first()?->name;
        }

        $daysLeft = $tier === 'trial' ? max(0, (int) now()->startOfDay()->diffInDays($limits->limitsStartAt()->copy()->startOfDay(), false)) : null;
        $freeIsCurrent = in_array($tier, ['trial', 'free'], true);
    @endphp

    <div style="max-width: 1080px; margin: 0 auto;">

        <div style="text-align: center; margin-bottom: 28px;">
            <h2 style="font-size: 26px; font-weight: 700; color: #1E3A5F; margin: 0 0 8px; font-family: 'Poppins','Inter',sans-serif; text-wrap: balance;">
                Elija el plan para su práctica
            </h2>
            <p style="font-size: 15px; color: #475569; max-width: 60ch; margin: 0 auto; line-height: 1.6;">
                Elija según cuántos procesos quiere que LegalWeb revise por usted cada día. Sin permanencia.
            </p>
        </div>

        @php
            $referrals = app(\App\Services\ReferralProgram::class);
            $referralDiscount = $firmForPlans && $referrals->isEligibleForDiscount($firmForPlans);
            $bankedMonths = (int) ($firmForPlans?->referral_credit_months ?? 0);
        @endphp
        @if($referralDiscount || $bankedMonths > 0)
            <div role="status" style="display: flex; gap: 12px; align-items: flex-start; margin: 0 0 20px; padding: 14px 18px; border-radius: 12px; background: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 14.5px; line-height: 1.55;">
                <x-filament::icon icon="heroicon-o-gift" style="width: 22px; height: 22px; flex: none; margin-top: 1px;" />
                <div>
                    @if($referralDiscount)
                        <strong>Tiene {{ \App\Services\ReferralProgram::DISCOUNT_PERCENT }} % de descuento en su primer pago</strong> porque un colega lo invitó. Se aplica solo al pagar; no necesita código.
                    @endif
                    @if($bankedMonths > 0)
                        @if($referralDiscount)<br>@endif
                        <strong>Tiene {{ $bankedMonths === 1 ? '1 mes gratis guardado' : $bankedMonths.' meses gratis guardados' }}</strong> por invitar colegas: se suman a su plan cuando haga su próximo pago.
                    @endif
                </div>
            </div>
        @endif

        @if($freePlan)
            <div class="lw-free {{ $freeIsCurrent ? 'is-current' : '' }}">
                <div style="flex: 1 1 420px;">
                    <h3 class="lw-plan-name" style="margin: 0 0 4px;">
                        Gratuito <span style="font-size: 15px; font-weight: 600; color: #047857; margin-left: 6px;">$0 para siempre</span>
                        @if($freeIsCurrent)
                            <span class="lw-badge lw-badge--green">{{ $tier === 'trial' ? 'Su plan ahora: prueba con todo' : 'Su plan actual' }}</span>
                        @endif
                    </h3>
                    <p style="margin: 0; font-size: 14.5px; line-height: 1.55; color: #334155; max-width: 70ch;">
                        LegalWeb revisa <strong>{{ $freePlan->max_cases ?: 3 }} procesos cada día</strong> y le avisa de cada actuación. Solo usted y {{ $freePlan->ai_monthly_limit ?? 5 }} consultas de IA al mes.
                        @if($tier === 'trial')
                            <br><strong style="color: #92400E;">Le quedan {{ $daysLeft }} días de prueba con todo incluido;</strong> desde el {{ $limits->limitsStartAt()->format('d/m/Y') }} aplica este plan si no elige otro.
                        @endif
                    </p>
                </div>
            </div>
        @endif

        <p class="lw-explain">
            <strong>¿Qué es un proceso vigilado?</strong> Uno que LegalWeb consulta cada madrugada: en la Rama Judicial le avisa de cada actuación nueva; en SAMAI revisa los datos generales (ponente, despacho, si se archiva). Si tiene más procesos de los que cubre su plan, no se borra ninguno: los demás se guardan completos, sin revisión diaria, y usted elige cuáles vigilar.
        </p>

        <div class="lw-plans-grid" style="grid-template-columns: repeat({{ max(1, $gridPlans->count()) }}, minmax(0, 1fr));">
            @foreach($gridPlans as $plan)
                @php
                    $isCurrent = $tier === 'paid' && $currentPlan?->id === $plan->id;
                    $isRecommended = ! $isCurrent && $plan->name === $recommendedName;
                @endphp
                <div @class(['lw-plan', 'is-current' => $isCurrent, 'is-recommended' => $isRecommended])>
                    @if($isCurrent)
                        <span class="lw-badge lw-badge--green lw-badge--top">Su plan actual</span>
                    @elseif($isRecommended)
                        <span class="lw-badge lw-badge--blue lw-badge--top">Recomendado para usted</span>
                    @endif
                    <h3 class="lw-plan-name">{{ $plan->name }}</h3>
                    <p class="lw-plan-for">{{ $planFor($plan) }}</p>
                    <div class="lw-price">
                        <span class="lw-price-amount">{{ $money($plan->price_monthly) }}</span>
                        <span class="lw-price-unit">COP al mes</span>
                    </div>

                    <div style="margin: 18px 0 4px;">
                        @include('filament.pages.partials.plan-features', ['features' => $planFeatures($plan)])
                    </div>

                    @include('filament.pages.partials.plan-checkout', ['plan' => $plan, 'isCurrent' => $isCurrent, 'isRecommended' => $isRecommended, 'tier' => $tier, 'money' => $money])
                </div>
            @endforeach
        </div>

        @foreach($teamPlans as $plan)
            @php $isCurrent = $tier === 'paid' && $currentPlan?->id === $plan->id; @endphp
            <div @class(['lw-plan', 'lw-plan--wide', 'is-current' => $isCurrent])>
                <div>
                    <h3 class="lw-plan-name">
                        {{ $plan->name }}
                        <span style="font-size: 15px; font-weight: 600; color: #334155; margin-left: 6px;">{{ $money($plan->price_monthly) }} COP al mes</span>
                        @if($isCurrent)<span class="lw-badge lw-badge--green">Su plan actual</span>@endif
                    </h3>
                    <p class="lw-plan-for" style="margin-bottom: 12px;">{{ $planFor($plan) }}</p>
                    @include('filament.pages.partials.plan-features', ['features' => $planFeatures($plan)])
                </div>
                <div>
                    @include('filament.pages.partials.plan-checkout', ['plan' => $plan, 'isCurrent' => $isCurrent, 'isRecommended' => false, 'tier' => $tier, 'money' => $money])
                </div>
            </div>
        @endforeach

        <div class="lw-common">
            <p style="margin: 0 0 8px; font-size: 14px; font-weight: 600; color: #1E3A5F;">En todos los planes</p>
            <ul>
                <li>Rama Judicial y SAMAI, revisión diaria</li>
                <li>Aviso el mismo día si una consulta falla</li>
                <li>Informe de verificación cada lunes</li>
                <li>Agenda y calculadora de términos</li>
                <li>Importación de procesos por nombre o cédula</li>
                <li>Vigilancia de clientes: le avisamos si aparecen en un proceso nuevo</li>
                <li>Sus datos se conservan aunque cambie de plan</li>
            </ul>
        </div>

        @if($this->canManageAutoRenew())
            @php $firm = auth()->user()->firm; @endphp
            {{-- Pago automatico: la tarjeta se tokeniza en el navegador directamente con Wompi; a LegalWeb solo llega el token. --}}
            <div style="background: #fff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 24px; margin-bottom: 24px;">
                <h3 style="margin: 0 0 6px; font-size: 17px; font-weight: 700; color: #1E3A5F;">Pago automático de la renovación</h3>

                @if($firm->hasAutoRenewCard())
                    <p style="margin: 0 0 14px; font-size: 14px; color: #475569;">
                        Activo con su <strong>{{ $firm->card_brand }} terminada en {{ $firm->card_last_four }}</strong>.
                        Cobramos la renovación el día anterior al vencimiento y le avisamos si el banco no la aprueba.
                        En su extracto el cobro aparece como <strong>{{ \App\Services\WompiRecurringService::statementName() }}</strong>.
                    </p>
                    <x-filament::button color="gray" wire:click="removeCard" wire:confirm="¿Quitar la tarjeta y desactivar el pago automático?">
                        Quitar tarjeta y desactivar
                    </x-filament::button>
                @else
                    @php $acceptance = $this->getWompiAcceptance(); @endphp
                    <p style="margin: 0 0 16px; font-size: 14px; color: #475569;">
                        Registre una tarjeta y renovamos su plan solos el día anterior al vencimiento. Puede quitarla cuando quiera.
                        Los datos de la tarjeta van directo a Wompi: LegalWeb nunca los ve ni los guarda.
                    </p>

                    @if(! $acceptance)
                        <p style="font-size: 13px; color: #B45309;">Wompi no está respondiendo en este momento. Intente de nuevo en unos minutos.</p>
                    @else
                        <div x-data="{
                                number: '', expMonth: '', expYear: '', cvc: '', holder: '',
                                acceptTerms: false, acceptData: false, authorize: false,
                                busy: false, error: '',
                                async submit() {
                                    this.error = '';
                                    if (! this.acceptTerms || ! this.acceptData || ! this.authorize) { this.error = 'Debe aceptar las tres autorizaciones.'; return; }
                                    this.busy = true;
                                    try {
                                        const response = await fetch(@js(config('services.wompi.base_url').'/tokens/cards'), {
                                            method: 'POST',
                                            headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + @js((string) config('services.wompi.public_key')) },
                                            body: JSON.stringify({
                                                number: this.number.replace(/\s+/g, ''),
                                                cvc: this.cvc.trim(),
                                                exp_month: this.expMonth.trim().padStart(2, '0'),
                                                exp_year: this.expYear.trim().slice(-2),
                                                card_holder: this.holder.trim(),
                                            }),
                                        });
                                        const json = await response.json();
                                        if (! response.ok || ! json.data || ! json.data.id) { throw new Error('Wompi no aceptó los datos de la tarjeta. Revíselos.'); }
                                        // Se borran del formulario: el numero nunca se envia a LegalWeb.
                                        this.number = ''; this.cvc = '';
                                        await $wire.registerCard(json.data.id, @js($acceptance['acceptance_token']), @js($acceptance['personal_auth_token']), this.authorize);
                                    } catch (e) {
                                        this.error = e.message || 'No se pudo registrar la tarjeta.';
                                    } finally {
                                        this.busy = false;
                                    }
                                },
                            }" style="display: grid; gap: 12px; max-width: 520px;">
                            <input x-model="holder" type="text" autocomplete="cc-name" placeholder="Nombre como aparece en la tarjeta" class="fi-input" style="border: 1px solid #CBD5E1; border-radius: 8px; padding: 9px 12px;">
                            <input x-model="number" type="text" inputmode="numeric" autocomplete="cc-number" placeholder="Número de la tarjeta" class="fi-input" style="border: 1px solid #CBD5E1; border-radius: 8px; padding: 9px 12px;">
                            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px;">
                                <input x-model="expMonth" type="text" inputmode="numeric" autocomplete="cc-exp-month" placeholder="Mes (MM)" class="fi-input" style="border: 1px solid #CBD5E1; border-radius: 8px; padding: 9px 12px;">
                                <input x-model="expYear" type="text" inputmode="numeric" autocomplete="cc-exp-year" placeholder="Año (AA)" class="fi-input" style="border: 1px solid #CBD5E1; border-radius: 8px; padding: 9px 12px;">
                                <input x-model="cvc" type="password" inputmode="numeric" autocomplete="cc-csc" placeholder="CVC" class="fi-input" style="border: 1px solid #CBD5E1; border-radius: 8px; padding: 9px 12px;">
                            </div>
                            <label style="font-size: 13px; color: #334155; display: flex; gap: 8px; align-items: flex-start;">
                                <input type="checkbox" x-model="acceptTerms" style="margin-top: 3px;">
                                <span>Acepto los <a href="{{ $acceptance['acceptance_permalink'] }}" target="_blank" rel="noopener" style="color: #2563EB; text-decoration: underline;">términos y condiciones de Wompi</a>.</span>
                            </label>
                            <label style="font-size: 13px; color: #334155; display: flex; gap: 8px; align-items: flex-start;">
                                <input type="checkbox" x-model="acceptData" style="margin-top: 3px;">
                                <span>Autorizo a Wompi el <a href="{{ $acceptance['personal_auth_permalink'] }}" target="_blank" rel="noopener" style="color: #2563EB; text-decoration: underline;">tratamiento de mis datos personales</a>.</span>
                            </label>
                            <label style="font-size: 13px; color: #334155; display: flex; gap: 8px; align-items: flex-start;">
                                <input type="checkbox" x-model="authorize" style="margin-top: 3px;">
                                <span>Autorizo a LegalWeb a cobrar automáticamente a esta tarjeta el valor de mi plan en cada renovación, hasta que la quite en Mi Plan. Entiendo que el cobro aparecerá en mi extracto como <strong>{{ \App\Services\WompiRecurringService::statementName() }}</strong>, el comercio que procesa los pagos de LegalWeb.</span>
                            </label>
                            <p x-show="error" x-text="error" style="font-size: 13px; color: #B91C1C; margin: 0;"></p>
                            <div>
                                <x-filament::button type="button" x-on:click="submit()" x-bind:disabled="busy">
                                    <span x-show="! busy">Registrar tarjeta y activar pago automático</span>
                                    <span x-show="busy">Registrando…</span>
                                </x-filament::button>
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        @endif

        <p style="text-align: center; font-size: 13px; color: #94A3B8;">
            Precios en pesos colombianos. Pago seguro con Wompi; en el extracto de su tarjeta el cobro aparece como {{ \App\Services\WompiRecurringService::statementName() }}.
        </p>
    </div>

    <style>
        /* Gratuito en una franja; tres planes comparables; Firma en una fila aparte. */
        .lw-free { display: flex; flex-wrap: wrap; align-items: center; gap: 16px 32px; margin-bottom: 14px; padding: 20px 24px; background: #fff; border: 1px solid #E2E8F0; border-radius: 14px; }
        .lw-free.is-current { border-color: #6EE7B7; background: #F0FDF4; }
        .lw-explain { margin: 0 0 28px; font-size: 13.5px; line-height: 1.6; color: #475569; max-width: 92ch; }
        .lw-explain strong { color: #1E3A5F; }
        .lw-plans-grid { display: grid; gap: 20px; margin-bottom: 20px; }
        .lw-plan { position: relative; display: flex; flex-direction: column; padding: 26px 24px 22px; background: #fff; border: 1px solid #E2E8F0; border-radius: 14px; }
        .lw-plan.is-recommended { border: 2px solid #3A86FF; }
        .lw-plan.is-current { border: 2px solid #10b981; }
        .lw-plan--wide { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(260px, 1fr); gap: 24px 40px; align-items: end; margin-bottom: 20px; }
        .lw-plan-name { font-family: 'Poppins', 'Inter', sans-serif; font-size: 20px; font-weight: 700; color: #1E3A5F; margin: 0 0 4px; }
        .lw-plan-for { font-size: 14px; color: #475569; margin: 0 0 16px; line-height: 1.5; }
        .lw-badge { display: inline-block; margin-left: 8px; padding: 3px 10px; border-radius: 999px; font-family: 'Inter', sans-serif; font-size: 12px; font-weight: 600; vertical-align: middle; white-space: nowrap; }
        .lw-badge--green { background: #D1FAE5; color: #065F46; }
        .lw-badge--blue { background: #3A86FF; color: #fff; }
        .lw-badge--top { position: absolute; top: -12px; left: 24px; margin: 0; }
        .lw-common { margin: 4px 0 28px; padding: 18px 22px; background: #F8FAFC; border-radius: 12px; }
        .lw-common ul { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 6px 24px; margin: 0; padding: 0 0 0 18px; font-size: 13.5px; color: #334155; line-height: 1.5; }
        .lw-buy { width: 100%; padding: 12px; background: #fff; color: #1E3A5F; font-size: 15px; font-weight: 600; border: 1px solid #1E3A5F; border-radius: 10px; cursor: pointer; transition: background-color .15s ease, color .15s ease; }
        .lw-buy:hover { background: #1E3A5F; color: #fff; }
        .lw-buy.is-primary { background: #3A86FF; border-color: #3A86FF; color: #fff; }
        .lw-buy.is-primary:hover { background: #2563EB; border-color: #2563EB; }
        .lw-buy:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
        @media (max-width: 1100px) {
            .lw-plans-grid { grid-template-columns: 1fr !important; max-width: 520px; margin-inline: auto; }
            .lw-plan--wide { grid-template-columns: 1fr; max-width: 520px; margin-inline: auto; }
        }
        .lw-coupon { font-size: 13px; color: #475569; }
        .lw-coupon summary::-webkit-details-marker { display: none; }
        .lw-coupon summary { list-style: none; cursor: pointer; padding: 6px 0; font-weight: 500; color: #1d4ed8; text-decoration: underline; text-underline-offset: 3px; }

        /* Precio: el monto y la unidad nunca se parten en varias lineas. */
        .lw-price { display: flex; flex-wrap: wrap; align-items: baseline; column-gap: 8px; row-gap: 2px; }
        .lw-price-amount { font-family: 'Poppins', 'Inter', sans-serif; font-size: 2.1rem; font-weight: 800; color: #1E3A5F; line-height: 1; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .lw-price-unit { font-size: 14px; color: #64748B; font-weight: 600; white-space: nowrap; }

        /* Forma de pago: dos opciones visibles en lugar de una lista desplegable. */
        .lw-cycle { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin: 0; padding: 0; border: 0; min-width: 0; }
        .lw-cycle label { position: relative; display: flex; flex-direction: column; gap: 2px; padding: 10px 12px; border: 1px solid #CBD5E1; border-radius: 10px; background: #fff; cursor: pointer; transition: border-color .15s ease, background-color .15s ease; }
        .lw-cycle label:hover { border-color: #94a3b8; }
        .lw-cycle input { position: absolute; opacity: 0; pointer-events: none; }
        .lw-cycle label:has(input:checked) { border-color: #2563eb; background: #eff6ff; box-shadow: inset 0 0 0 1px #2563eb; }
        .lw-cycle label:has(input:focus-visible) { outline: 2px solid #2563eb; outline-offset: 2px; }
        .lw-cycle-name { font-size: 13px; font-weight: 600; color: #1E3A5F; }
        .lw-cycle-price { font-size: 14px; font-weight: 600; color: #0f172a; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .lw-cycle-save { font-size: 12px; font-weight: 600; color: #047857; line-height: 1.3; }
        .lw-sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
        @media (prefers-reduced-motion: reduce) { .lw-cycle label, .lw-buy { transition: none; } }
    </style>

</x-filament-panels::page>
