<?php

namespace App\Services;

use App\Models\CaseEvent;
use App\Models\Firm;
use App\Models\LegalCase;
use App\Models\Reminder;
use App\Models\TybaSyncLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Reporte del caso para el cliente (PDF): lo usan el envio mensual automatico
 * y la descarga manual desde la ficha del caso, para que ambos salgan iguales.
 */
class CaseReportPdf
{
    /**
     * Genera el PDF del periodo indicado.
     */
    public function render(LegalCase $case, Carbon $from, Carbon $to, string $periodo): DomPdf
    {
        return Pdf::loadView('reports.monthly-case-report', $this->viewData($case, $from, $to, $periodo))
            ->setPaper('letter');
    }

    /**
     * Datos que recibe la plantilla del reporte.
     *
     * @return array<string, mixed>
     */
    public function viewData(LegalCase $case, Carbon $from, Carbon $to, string $periodo): array
    {
        $case->loadMissing(['client', 'user', 'user.firm', 'caseType', 'flowProgress.flowStep']);
        $firm = $case->user?->firm;

        $actuaciones = CaseEvent::query()
            ->where('legal_case_id', $case->id)
            ->whereBetween('event_date', [$from, $to])
            ->orderBy('event_date')
            ->get();

        $vencimientos = Reminder::query()
            ->where('legal_case_id', $case->id)
            ->where('is_completed', false)
            ->where('due_date', '>=', now())
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        $revisiones = TybaSyncLog::where('legal_case_id', $case->id)
            ->whereBetween('created_at', [$from, $to])
            ->count();

        return [
            'case' => $case,
            'client' => $case->client,
            'firm' => $firm,
            'firmLogo' => $this->logoDataUri($firm),
            'periodo' => $periodo,
            'generated_at' => now(),
            'actuaciones' => $actuaciones,
            'vencimientos' => $vencimientos,
            'flowProgress' => $case->flowProgress->sortBy('flowStep.order')->values(),
            'revisiones' => $revisiones,
        ];
    }

    /**
     * Logo de la firma incrustado en el PDF (solo PNG o JPG, que dompdf dibuja sin extensiones extra).
     */
    private function logoDataUri(?Firm $firm): ?string
    {
        if (! $firm?->logo_path) {
            return null;
        }

        $extension = strtolower(pathinfo($firm->logo_path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            default => null,
        };

        $disk = Storage::disk('public');

        if (! $mime || ! $disk->exists($firm->logo_path)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($disk->get($firm->logo_path));
    }
}
