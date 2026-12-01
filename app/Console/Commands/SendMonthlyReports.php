<?php

namespace App\Console\Commands;

use App\Models\LegalCase;
use App\Models\Scopes\FirmScope;
use App\Notifications\MonthlyReportNotification;
use App\Services\CaseReportPdf;
use App\Services\GeneratedFileStore;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('app:send-monthly-reports')]
#[Description('Genera y envía reportes mensuales de casos a los clientes')]
class SendMonthlyReports extends Command
{
    public function handle(CaseReportPdf $reportPdf): void
    {
        $previousMonth = now()->subMonth();
        $startOfMonth = $previousMonth->copy()->startOfMonth();
        $endOfMonth = $previousMonth->copy()->endOfMonth();
        $periodo = $previousMonth->translatedFormat('F Y');

        // Obtener casos con reporte automatico habilitado
        $cases = LegalCase::withoutGlobalScope(FirmScope::class)
            ->with(['client', 'user', 'user.firm', 'caseType', 'flowProgress.flowStep'])
            ->where('auto_report_enabled', true)
            ->whereIn('status', ['abierto', 'en_progreso', 'en_espera'])
            ->whereHas('client', fn ($q) => $q->whereNotNull('email')->where('email', '!=', ''))
            ->get();

        $this->info("Casos a reportar: {$cases->count()}");
        $sent = 0;

        foreach ($cases as $case) {
            $client = $case->client;
            $firm = $case->user?->firm;

            if (! $client?->email || ! $firm) {
                continue;
            }

            $pdf = $reportPdf->render($case, $startOfMonth, $endOfMonth, $periodo);

            $fileName = "reporte_{$case->case_number}_{$previousMonth->format('Y_m')}_".Str::random(16).'.pdf';
            $path = app(GeneratedFileStore::class)->internalPathFor($case->firm_id, $fileName);

            $pdf->save($path);

            // Enviar al cliente
            $client->notify(new MonthlyReportNotification($case, $path, $periodo));

            $sent++;
            $this->info("Enviado: {$case->case_number} -> {$client->email}");
        }

        $this->info("Total reportes enviados: {$sent}");
    }
}
