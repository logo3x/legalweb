<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    {{-- dompdf: solo DejaVu Sans normal/bold y sin reinicio "* { margin: 0 }" (borra los margenes de la pagina). --}}
    <style>
        @page { margin: 42px 52px 64px 52px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5px; color: #1F2937; line-height: 1.5; margin: 0; }
        h1, h2, p { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; }

        .head { border-bottom: 3px solid #1E3A5F; padding-bottom: 12px; }
        .head__firm { font-size: 15px; font-weight: bold; color: #1E3A5F; }
        .head__logo { max-height: 50px; max-width: 200px; }
        .head__muted { font-size: 9px; color: #64748B; }
        .head__title { text-align: right; }
        .head__title h1 { font-size: 16px; color: #1E3A5F; letter-spacing: 0.5px; }
        .head__number { font-size: 14px; font-weight: bold; color: #2F7BF5; }

        .voided { margin-top: 12px; padding: 8px 12px; background: #FEE2E2; color: #991B1B; font-weight: bold; text-align: center; letter-spacing: 1px; }
        .paid { margin-top: 12px; padding: 8px 12px; background: #D1FAE5; color: #065F46; font-weight: bold; text-align: center; letter-spacing: 1px; }

        .place { margin: 14px 0 12px; }

        .party { margin-bottom: 8px; }
        .party__label { font-size: 9px; font-weight: bold; color: #64748B; letter-spacing: 1px; }
        .party__name { font-size: 12px; font-weight: bold; color: #111827; }

        .sum { margin: 12px 0; padding: 10px 14px; background: #F5F7FA; border-left: 3px solid #1E3A5F; }
        .sum__value { font-size: 16px; font-weight: bold; color: #1E3A5F; }
        .sum__words { font-size: 10px; font-weight: bold; color: #334155; margin-top: 2px; }

        .section { margin-top: 14px; }
        .section h2 { font-size: 11.5px; font-weight: bold; color: #1E3A5F; padding-bottom: 4px; border-bottom: 1px solid #CBD5E1; margin-bottom: 6px; }

        .lines th { text-align: left; font-size: 9px; font-weight: bold; color: #475569; background: #F5F7FA; padding: 6px 8px; }
        .lines td { padding: 5px 8px; border-bottom: 1px solid #EEF2F6; }
        .lines .num { text-align: right; white-space: nowrap; }
        .lines .date { width: 70px; white-space: nowrap; }
        .lines tfoot td { font-weight: bold; color: #1E3A5F; border-bottom: 0; border-top: 2px solid #1E3A5F; }
        .lines tr { page-break-inside: avoid; }

        .info td { padding: 3px 0; }
        .info .label { width: 19%; color: #64748B; padding-right: 8px; }

        .notes { font-size: 9.5px; color: #334155; white-space: pre-line; }

        .sign { margin-top: 38px; width: 52%; page-break-inside: avoid; }
        .sign__line { border-top: 1px solid #1F2937; padding-top: 4px; }

        .footer { position: fixed; left: 0; right: 0; bottom: -44px; border-top: 1px solid #CBD5E1; padding-top: 6px; font-size: 8.5px; color: #64748B; text-align: center; }
    </style>
</head>
<body>
@php
    $issuer = $account->issuer;
    $customer = $account->customer;
    $money = fn (float $value): string => '$'.number_format($value, 0, ',', '.');
    $typeLabels = ['hora' => 'Horas', 'gasto' => 'Gasto', 'concepto' => 'Concepto'];
    $city = $issuer['city'] ?? null;
    $hasBank = filled($issuer['bank_account_number'] ?? null);
@endphp

    <div class="footer">
        {{ $issuer['trade_name'] ?? $issuer['name'] }}
        @if(! empty($issuer['email'])) · {{ $issuer['email'] }}@endif
        @if(! empty($issuer['phone'])) · {{ $issuer['phone'] }}@endif
        · Generado con LegalWeb
    </div>

    <table class="head">
        <tr>
            <td style="vertical-align: middle;">
                @if($logo)
                    <img src="{{ $logo }}" class="head__logo" alt="{{ $issuer['trade_name'] ?? $issuer['name'] }}">
                @else
                    <div class="head__firm">{{ $issuer['trade_name'] ?? $issuer['name'] }}</div>
                @endif
                @if(! empty($issuer['address']))
                    <div class="head__muted">{{ $issuer['address'] }}{{ $city ? ', '.$city : '' }}</div>
                @endif
            </td>
            <td class="head__title" style="vertical-align: middle; width: 45%;">
                <h1>CUENTA DE COBRO</h1>
                <div class="head__number">N.º {{ $account->formattedNumber() }}</div>
            </td>
        </tr>
    </table>

    @if($account->isVoided())
        <div class="voided">CUENTA ANULADA EL {{ mb_strtoupper($account->voided_at?->translatedFormat('j \d\e F \d\e Y') ?? '') }} · SIN VALIDEZ PARA EL COBRO</div>
    @elseif($account->status === 'pagada')
        <div class="paid">PAGADA EL {{ mb_strtoupper($account->paid_at?->translatedFormat('j \d\e F \d\e Y') ?? '') }}</div>
    @endif

    <p class="place">{{ $city ? $city.', ' : '' }}{{ $account->issued_on->translatedFormat('j \d\e F \d\e Y') }}</p>

    <div class="party">
        <div class="party__name">{{ mb_strtoupper($customer['name'] ?? '') }}</div>
        @if(! empty($customer['document']))<div>{{ $customer['document'] }}</div>@endif
        @if(! empty($customer['address']))<div>{{ $customer['address'] }}{{ ! empty($customer['city']) ? ', '.$customer['city'] : '' }}</div>@endif
    </div>

    <div class="party">
        <div class="party__label">DEBE A:</div>
        <div class="party__name">{{ mb_strtoupper($issuer['name'] ?? '') }}</div>
        @if(! empty($issuer['document']))<div>{{ $issuer['document'] }}</div>@endif
    </div>

    <div class="sum">
        <div class="party__label">LA SUMA DE:</div>
        <div class="sum__value">{{ $money((float) $account->total) }}</div>
        <div class="sum__words">{{ $totalInWords }}</div>
    </div>

    <div class="party">
        <div class="party__label">POR CONCEPTO DE:</div>
        <div>{{ $account->concept }}</div>
        <div class="head__muted">
            Proceso {{ $customer['case_number'] ?? '' }}@if(! empty($customer['external_case_number'])) · Radicado {{ $customer['external_case_number'] }}@endif
        </div>
    </div>

    <div class="section">
        <h2>Detalle</h2>
        <table class="lines">
            <thead>
                <tr>
                    <th class="date">Fecha</th>
                    <th>Descripción</th>
                    <th style="width: 70px;">Tipo</th>
                    <th class="num" style="width: 95px;">Valor</th>
                </tr>
            </thead>
            <tbody>
                @foreach($account->lines as $line)
                    <tr>
                        <td class="date">{{ ! empty($line['date']) ? \Illuminate\Support\Carbon::parse($line['date'])->format('d/m/Y') : '—' }}</td>
                        <td>
                            {{ $line['description'] }}
                            @if(($line['type'] ?? null) === 'hora' && ! empty($line['hours']))
                                <span class="head__muted">({{ rtrim(rtrim(number_format((float) $line['hours'], 2, ',', '.'), '0'), ',') }} h)</span>
                            @endif
                        </td>
                        <td>{{ $typeLabels[$line['type'] ?? ''] ?? '—' }}</td>
                        <td class="num">{{ $money((float) $line['amount']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align: right;">Total</td>
                    <td class="num">{{ $money((float) $account->total) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    @if($hasBank || $account->due_on)
        <div class="section">
            <h2>Forma de pago</h2>
            <table class="info">
                <tr>
                    <td class="label">Pagar a más tardar</td>
                    <td>@if($account->due_on)<strong>{{ $account->due_on->translatedFormat('j \d\e F \d\e Y') }}</strong>@else — @endif</td>
                    @if($hasBank)
                        <td class="label">Banco</td>
                        <td>{{ $issuer['bank_name'] }}</td>
                    @endif
                </tr>
                @if($hasBank)
                    <tr>
                        <td class="label">Número de cuenta</td>
                        <td><strong>{{ $issuer['bank_account_number'] }}</strong></td>
                        <td class="label">Tipo de cuenta</td>
                        <td>{{ ucfirst((string) ($issuer['bank_account_type'] ?? '')) }}</td>
                    </tr>
                    <tr>
                        <td class="label">Titular</td>
                        <td colspan="3">{{ $issuer['bank_account_holder'] ?: $issuer['name'] }}</td>
                    </tr>
                @endif
            </table>
        </div>
    @endif

    @if(! empty($issuer['notes']))
        <div class="section">
            <h2>Notas</h2>
            <p class="notes">{{ $issuer['notes'] }}</p>
        </div>
    @endif

    <div class="sign">
        <div class="sign__line">
            <strong>{{ $issuer['signer'] ?? $issuer['name'] }}</strong><br>
            {{ $issuer['name'] }}@if(! empty($issuer['document'])) · {{ $issuer['document'] }}@endif
        </div>
    </div>
</body>
</html>
