<?php

namespace App\Filament\Widgets;

use App\Models\LegalCase;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class CasesByStatusChart extends ApexChartWidget
{
    protected static ?string $chartId = 'casesByStatusChart';

    protected static ?string $heading = 'Casos por estado';

    protected static ?int $sort = 3;

    /**
     * Vive en Reportes (solo administradores), no en el Escritorio.
     */
    protected static bool $isDiscovered = false;

    public static function canView(): bool
    {
        $firmId = auth()->user()?->firm_id;
        if (! $firmId) {
            return false;
        }

        return LegalCase::where('firm_id', $firmId)->exists();
    }

    protected function getOptions(): array
    {
        $firmId = auth()->user()?->firm_id;

        $statuses = LegalCase::where('firm_id', $firmId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->filter(fn ($v, $k) => ! empty($k));

        $labels = [
            'abierto' => 'Abierto',
            'en_progreso' => 'En progreso',
            'en_espera' => 'En espera',
            'cerrado' => 'Cerrado',
            'archivado' => 'Archivado',
        ];

        $colors = [
            'abierto' => '#3B82F6',
            'en_progreso' => '#F59E0B',
            'en_espera' => '#6B7280',
            'cerrado' => '#10B981',
            'archivado' => '#EF4444',
        ];

        $statuses = $statuses->sortBy(fn ($count, $status): int => array_search($status, array_keys($labels), true) === false ? 99 : array_search($status, array_keys($labels), true));

        $data = $statuses->mapWithKeys(fn ($count, $status) => [
            $labels[$status] ?? $status => (int) $count,
        ]);

        if ($data->isEmpty()) {
            $data = collect(['Sin datos' => 0]);
        }

        return [
            'chart' => ['type' => 'bar', 'height' => 300],
            'series' => [
                ['name' => 'Casos', 'data' => $data->values()->toArray()],
            ],
            'xaxis' => ['categories' => $data->keys()->toArray()],
            'colors' => collect($statuses->keys())->map(fn ($s) => $colors[$s] ?? '#6B7280')->values()->toArray() ?: ['#6B7280'],
            'plotOptions' => [
                // Barras horizontales: en el celular los nombres de los estados no se montan.
                'bar' => ['distributed' => true, 'borderRadius' => 4, 'horizontal' => true],
            ],
            'legend' => ['show' => false],
        ];
    }
}
