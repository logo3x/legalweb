{{-- Modal "Ver en mi calendario": enlace privado .ics e instrucciones por aplicacion. --}}
@php
    $webcal = preg_replace('#^https?://#', 'webcal://', $url);
    $googleUrl = 'https://calendar.google.com/calendar/r?cid='.rawurlencode($webcal);
@endphp

<style>
    .lw-cal { display: grid; gap: 16px; font-size: 14.5px; line-height: 1.6; color: #334155; }
    .dark .lw-cal { color: #CBD5E1; }
    .lw-cal p { margin: 0; }
    .lw-cal-link { display: flex; gap: 8px; flex-wrap: wrap; }
    .lw-cal-link input { flex: 1 1 240px; min-height: 44px; padding: 10px 12px; border: 1px solid #94A3B8; border-radius: 10px; font-size: 13.5px; color: #0F172A; background: #F8FAFC; }
    .dark .lw-cal-link input { color: #E2E8F0; background: rgb(255 255 255 / .05); border-color: rgb(255 255 255 / .2); }
    .lw-cal-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 10px 16px; border-radius: 10px; font-weight: 600; font-size: 14px; text-decoration: none; cursor: pointer; border: 1px solid #CBD5E1; background: #fff; color: #1E3A5F; }
    .lw-cal-btn--primary { background: #1E3A5F; border-color: #1E3A5F; color: #fff; }
    .lw-cal h3 { margin: 0 0 4px; font-size: 15px; font-weight: 700; color: #1E3A5F; }
    .dark .lw-cal h3 { color: #E2E8F0; }
    .lw-cal ol { margin: 0; padding-left: 1.3em; }
    .lw-cal-note { font-size: 13.5px; color: #64748B; }
    .dark .lw-cal-note { color: #94A3B8; }
</style>

<div class="lw-cal">
    <p>Sus <strong>términos, audiencias y recordatorios</strong> aparecen solos en su calendario y se actualizan cada pocas horas. No tiene que copiar nada a mano.</p>

    <div class="lw-cal-link" x-data="{ copied: false }">
        <label for="lw-cal-url" style="position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap;">Enlace de su calendario</label>
        <input id="lw-cal-url" type="text" readonly value="{{ $url }}" x-on:focus="$el.select()">
        <button type="button" class="lw-cal-btn lw-cal-btn--primary"
            x-on:click="navigator.clipboard.writeText(@js($url)); copied = true; setTimeout(() => copied = false, 2500)">
            <span x-show="! copied">Copiar enlace</span>
            <span x-show="copied" x-cloak>¡Copiado!</span>
        </button>
    </div>

    <div>
        <h3>Google Calendar</h3>
        <p><a class="lw-cal-btn" href="{{ $googleUrl }}" target="_blank" rel="noopener">Agregar a Google Calendar</a></p>
        <p class="lw-cal-note" style="margin-top: 6px;">Si el botón no funciona: en Google Calendar, junto a «Otros calendarios», toque <strong>+</strong> → <strong>Desde URL</strong>, pegue el enlace y toque <strong>Agregar calendario</strong>. Aparece también en su celular Android.</p>
    </div>

    <div>
        <h3>Outlook</h3>
        <ol>
            <li>En Outlook (web o escritorio), vaya a <strong>Calendario</strong> → <strong>Agregar calendario</strong>.</li>
            <li>Elija <strong>Suscribirse desde la web</strong>, pegue el enlace y guarde.</li>
        </ol>
    </div>

    <div>
        <h3>iPhone</h3>
        <p><a class="lw-cal-btn" href="{{ $webcal }}">Abrir en el iPhone</a></p>
        <p class="lw-cal-note" style="margin-top: 6px;">O en <strong>Ajustes</strong> → <strong>Calendario</strong> → <strong>Cuentas</strong> → <strong>Añadir cuenta</strong> → <strong>Otra</strong> → <strong>Añadir calendario suscrito</strong>, y pegue el enlace.</p>
    </div>

    <p class="lw-cal-note"><strong>Este enlace es personal.</strong> Quien lo tenga puede ver sus fechas y los números de sus procesos. Si lo compartió por error, use <strong>Cambiar enlace</strong>: el anterior deja de funcionar.</p>
</div>
