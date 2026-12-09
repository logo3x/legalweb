<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    {{-- dompdf: solo DejaVu Sans en normal y bold (otros pesos caen a una fuente con serifa) y nada de reinicio "* { margin: 0 }", que borra los margenes de la pagina. --}}
    <style>
        @page { margin: 42px 48px 70px 48px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5px; color: #1F2937; line-height: 1.5; margin: 0; }
        h1, h2, h3, p { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; }

        .brand { border-bottom: 3px solid #1E3A5F; padding-bottom: 14px; }
        .brand__firm { font-size: 15px; font-weight: bold; color: #1E3A5F; }
        .brand__logo { max-height: 46px; max-width: 190px; }
        .brand__meta { text-align: right; font-size: 9px; color: #64748B; }
        .brand__title { font-size: 17px; font-weight: bold; color: #1E3A5F; }
        .brand__period { font-size: 11px; color: #2F7BF5; font-weight: bold; }

        .intro { margin: 16px 0 12px; font-size: 11px; }

        .stats td { width: 33.33%; padding: 12px 8px; text-align: center; background: #F5F7FA; border: 4px solid #FFFFFF; }
        .stats__num { font-size: 20px; font-weight: bold; color: #1E3A5F; line-height: 1.2; }
        .stats__label { font-size: 9px; color: #475569; }

        .notice { margin-top: 12px; padding: 10px 14px; background: #EFF6FF; border-left: 3px solid #2F7BF5; font-size: 10.5px; color: #1E3A5F; }

        .section { margin-top: 22px; page-break-inside: avoid; }
        .list tr { page-break-inside: avoid; }
        .section h2 { font-size: 12.5px; font-weight: bold; color: #1E3A5F; padding-bottom: 5px; border-bottom: 1px solid #CBD5E1; margin-bottom: 8px; }

        .data { margin-bottom: 14px; }
        .data td { padding: 4px 0; border-bottom: 1px solid #EEF2F6; }
        .data .label { width: 15%; color: #64748B; padding-right: 8px; white-space: nowrap; }
        .data .value { padding-right: 14px; }
        .data .value { color: #111827; }

        .list th { text-align: left; font-size: 9px; font-weight: bold; color: #475569; background: #F5F7FA; padding: 6px 8px; }
        .list td { padding: 7px 8px; border-bottom: 1px solid #EEF2F6; }
        .list .date { width: 78px; white-space: nowrap; color: #334155; }
        .list .desc { font-size: 9.5px; color: #475569; margin-top: 2px; }

        .badge { padding: 2px 7px; border-radius: 3px; font-size: 8.5px; font-weight: bold; white-space: nowrap; }

        .footer { position: fixed; left: 0; right: 0; bottom: -48px; border-top: 1px solid #CBD5E1; padding-top: 7px; font-size: 8.5px; color: #64748B; }
        .footer td { vertical-align: top; }
    </style>
</head>
<body>
@php
    $statusLabels = [
        'abierto' => ['label' => 'Abierto', 'bg' => '#DBEAFE', 'color' => '#1E40AF'],
        'en_progreso' => ['label' => 'En curso', 'bg' => '#FEF3C7', 'color' => '#92400E'],
        'en_espera' => ['label' => 'En espera', 'bg' => '#F1F5F9', 'color' => '#334155'],
        'cerrado' => ['label' => 'Cerrado', 'bg' => '#D1FAE5', 'color' => '#065F46'],
        'archivado' => ['label' => 'Archivado', 'bg' => '#F1F5F9', 'color' => '#334155'],
    ];
    $status = $statusLabels[$case->status] ?? ['label' => ucfirst(str_replace('_', ' ', (string) $case->status)), 'bg' => '#F1F5F9', 'color' => '#334155'];

    $eventTypes = [
        'audiencia' => ['label' => 'Audiencia', 'bg' => '#FEF3C7', 'color' => '#92400E'],
        'sentencia' => ['label' => 'Sentencia', 'bg' => '#D1FAE5', 'color' => '#065F46'],
        'notificacion' => ['label' => 'Notificación', 'bg' => '#DBEAFE', 'color' => '#1E40AF'],
        'actuacion' => ['label' => 'Actuación', 'bg' => '#F1F5F9', 'color' => '#334155'],
        'memorial' => ['label' => 'Memorial', 'bg' => '#E0E7FF', 'color' => '#3730A3'],
        'auto' => ['label' => 'Auto', 'bg' => '#EDE9FE', 'color' => '#5B21B6'],
    ];

    $stepLabels = [
        'completado' => ['label' => 'Completada', 'bg' => '#D1FAE5', 'color' => '#065F46'],
        'en_progreso' => ['label' => 'En curso', 'bg' => '#FEF3C7', 'color' => '#92400E'],
        'pendiente' => ['label' => 'Pendiente', 'bg' => '#F1F5F9', 'color' => '#334155'],
        'omitido' => ['label' => 'No aplica', 'bg' => '#F1F5F9', 'color' => '#64748B'],
    ];

    $priorityLabels = [
        'urgente' => ['label' => 'Urgente', 'bg' => '#FEE2E2', 'color' => '#991B1B'],
        'alta' => ['label' => 'Alta', 'bg' => '#FEF3C7', 'color' => '#92400E'],
    ];

    $periodoTitulo = mb_strtoupper(mb_substr($periodo, 0, 1)).mb_substr($periodo, 1);
    $lawyer = $case->user;
    $fuente = $case->isSamai() ? 'SAMAI' : 'la Rama Judicial';
    $documento = $client?->document_number
        ? trim(($client->document_type ?? '').' terminado en '.mb_substr((string) $client->document_number, -4))
        : null;
@endphp

    {{-- Pie fijo en todas las paginas --}}
    <div class="footer">
        <table>
            <tr>
                <td>
                    <strong style="color: #1E3A5F;">{{ $firm?->name }}</strong>
                    @if($lawyer)
                        · Su abogado: {{ $lawyer->name }}{{ $lawyer->email ? ' · '.$lawyer->email : '' }}
                    @endif
                </td>
                <td style="text-align: right; width: 38%;">Documento informativo · Generado con LegalWeb</td>
            </tr>
        </table>
    </div>

    {{-- Encabezado --}}
    <table class="brand">
        <tr>
            <td style="vertical-align: middle;">
                @if($firmLogo)
                    <img src="{{ $firmLogo }}" class="brand__logo" alt="{{ $firm?->name }}">
                @else
                    <div class="brand__firm">{{ $firm?->name }}</div>
                @endif
            </td>
            <td class="brand__meta" style="vertical-align: middle; width: 45%;">
                <div class="brand__title">Informe mensual de su proceso</div>
                <div class="brand__period">{{ $periodoTitulo }}</div>
                <div>Generado el {{ $generated_at->translatedFormat('j \d\e F \d\e Y') }}</div>
            </td>
        </tr>
    </table>

    <p class="intro">
        {{ $client ? $client->full_name.', este' : 'Este' }} es el resumen de su proceso <strong>{{ $case->case_number }}</strong> durante {{ $periodo }}.
    </p>

    {{-- Datos del proceso --}}
    <table class="data">
        <tr>
            <td class="label">Proceso</td>
            <td class="value" colspan="3">{{ $case->title }}</td>
        </tr>
        <tr>
            <td class="label">Radicado</td>
            <td class="value">{{ $case->external_case_number ?: 'Sin radicado' }}</td>
            <td class="label">Estado</td>
            <td class="value"><span class="badge" style="background: {{ $status['bg'] }}; color: {{ $status['color'] }};">{{ $status['label'] }}</span></td>
        </tr>
        <tr>
            <td class="label">Despacho</td>
            <td class="value">{{ $case->court ?: '—' }}</td>
            <td class="label">Tipo</td>
            <td class="value">{{ $case->caseType->name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label">Juez o ponente</td>
            <td class="value">{{ $case->judge ?: '—' }}</td>
            <td class="label">Número interno</td>
            <td class="value">{{ $case->case_number }}</td>
        </tr>
        @if($client)
            <tr>
                <td class="label">Cliente</td>
                <td class="value" colspan="3">{{ $client->full_name }}{{ $documento ? ' · '.$documento : '' }}</td>
            </tr>
        @endif
    </table>

    {{-- Resumen --}}
    <table class="stats">
        <tr>
            <td>
                <div class="stats__num">{{ $actuaciones->count() }}</div>
                <div class="stats__label">{{ $actuaciones->count() === 1 ? 'Actuación nueva' : 'Actuaciones nuevas' }}</div>
            </td>
            <td>
                <div class="stats__num">{{ $vencimientos->count() }}</div>
                <div class="stats__label">{{ $vencimientos->count() === 1 ? 'Fecha próxima' : 'Fechas próximas' }}</div>
            </td>
            <td>
                <div class="stats__num">{{ $revisiones }}</div>
                <div class="stats__label">Revisiones en {{ $fuente }}</div>
            </td>
        </tr>
    </table>

    @if($actuaciones->isEmpty())
        <div class="notice">
            Durante {{ $periodo }} no hubo actuaciones nuevas en su proceso.
            @if($revisiones > 0)
                Lo revisamos {{ $revisiones }} {{ $revisiones === 1 ? 'vez' : 'veces' }} en {{ $fuente }} y le avisaremos apenas aparezca una novedad.
            @endif
        </div>
    @endif

    {{-- Actuaciones del periodo --}}
    @if($actuaciones->isNotEmpty())
        <div class="section">
            <h2>Lo que pasó en su proceso</h2>
            <table class="list">
                <thead>
                    <tr>
                        <th class="date">Fecha</th>
                        <th>Actuación</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($actuaciones as $event)
                        @php
                            $type = $eventTypes[$event->event_type] ?? null;
                            $description = $event->description && ! str_contains($event->description, 'Sincronizado') ? trim($event->description) : null;
                        @endphp
                        <tr>
                            <td class="date">{{ $event->event_date->format('d/m/Y') }}</td>
                            <td>
                                @if($type)<span class="badge" style="background: {{ $type['bg'] }}; color: {{ $type['color'] }};">{{ $type['label'] }}</span>&nbsp;@endif
                                <strong>{{ $event->title }}</strong>
                                @if($description)
                                    <div class="desc">{{ \Illuminate\Support\Str::limit($description, 400) }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Proximas fechas --}}
    @if($vencimientos->isNotEmpty())
        <div class="section">
            <h2>Próximas fechas</h2>
            <table class="list">
                <thead>
                    <tr>
                        <th class="date">Fecha</th>
                        <th>Qué pasa</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($vencimientos as $reminder)
                        @php $priority = $priorityLabels[$reminder->priority] ?? null; @endphp
                        <tr>
                            <td class="date">{{ $reminder->due_date->format('d/m/Y') }}</td>
                            <td>
                                <span class="badge" style="background: {{ $reminder->type === 'audiencia' ? '#FEF3C7' : '#DBEAFE' }}; color: {{ $reminder->type === 'audiencia' ? '#92400E' : '#1E40AF' }};">{{ $reminder->type === 'audiencia' ? 'Audiencia' : 'Vencimiento' }}</span>&nbsp;
                                {{ $reminder->title }}
                                @if($priority)&nbsp;<span class="badge" style="background: {{ $priority['bg'] }}; color: {{ $priority['color'] }};">{{ $priority['label'] }}</span>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Etapas --}}
    @if($flowProgress->isNotEmpty())
        <div class="section">
            <h2>Etapas del proceso</h2>
            <table class="list">
                <thead>
                    <tr>
                        <th style="width: 24px;">#</th>
                        <th>Etapa</th>
                        <th style="width: 80px;">Estado</th>
                        <th class="date">Terminada</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($flowProgress as $index => $step)
                        @php $stepStatus = $stepLabels[$step->status] ?? ['label' => ucfirst(str_replace('_', ' ', (string) $step->status)), 'bg' => '#F1F5F9', 'color' => '#334155']; @endphp
                        <tr>
                            <td style="color: #64748B;">{{ $index + 1 }}</td>
                            <td>{{ $step->flowStep->name ?? '—' }}</td>
                            <td><span class="badge" style="background: {{ $stepStatus['bg'] }}; color: {{ $stepStatus['color'] }};">{{ $stepStatus['label'] }}</span></td>
                            <td class="date">{{ $step->completed_at?->format('d/m/Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

</body>
</html>
