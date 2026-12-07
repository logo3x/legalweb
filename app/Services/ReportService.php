<?php

namespace App\Services;

use App\Models\CaseEvent;
use App\Models\CaseFlowProgress;
use App\Models\Client;
use App\Models\Firm;
use App\Models\LegalCase;
use App\Models\User;

class ReportService
{
    /**
     * Orden en que se muestran los estados: del caso recién creado al archivado.
     */
    private const STATUS_ORDER = ['abierto', 'en_progreso', 'en_espera', 'cerrado', 'archivado'];

    /**
     * Orden en que se muestran las prioridades: de la más urgente a la más baja.
     */
    private const PRIORITY_ORDER = ['urgente', 'alta', 'media', 'baja'];

    public function getFirmReport(Firm $firm): array
    {
        $firmFilter = fn ($q) => $q->withoutGlobalScopes()->where('firm_id', $firm->id);

        $totalCases = LegalCase::withoutGlobalScopes()->where('firm_id', $firm->id)->count();
        $totalClients = Client::withoutGlobalScopes()->where('firm_id', $firm->id)->count();
        $totalUsers = User::where('firm_id', $firm->id)->count();

        $casesByStatus = LegalCase::withoutGlobalScopes()
            ->where('firm_id', $firm->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->sortBy(fn ($total, $status): int => array_search($status, self::STATUS_ORDER, true) === false ? 99 : array_search($status, self::STATUS_ORDER, true))
            ->toArray();

        $casesByType = LegalCase::withoutGlobalScopes()
            ->where('firm_id', $firm->id)
            ->join('case_types', 'case_types.id', '=', 'legal_cases.case_type_id')
            ->selectRaw('case_types.name, count(*) as total')
            ->groupBy('case_types.name')
            ->pluck('total', 'name')
            ->toArray();

        $casesByPriority = LegalCase::withoutGlobalScopes()
            ->where('firm_id', $firm->id)
            ->selectRaw('priority, count(*) as total')
            ->groupBy('priority')
            ->pluck('total', 'priority')
            ->sortBy(fn ($total, $priority): int => array_search($priority, self::PRIORITY_ORDER, true) === false ? 99 : array_search($priority, self::PRIORITY_ORDER, true))
            ->toArray();

        $casesByLawyer = LegalCase::withoutGlobalScopes()
            ->where('legal_cases.firm_id', $firm->id)
            ->join('users', 'users.id', '=', 'legal_cases.user_id')
            ->selectRaw('users.name, count(*) as total')
            ->groupBy('users.name')
            ->pluck('total', 'name')
            ->toArray();

        $caseIds = LegalCase::withoutGlobalScopes()->where('firm_id', $firm->id)->pluck('id');

        $recentEvents = CaseEvent::whereIn('legal_case_id', $caseIds)
            ->where('event_date', '>=', now()->subDays(30))
            ->count();

        $completedSteps = CaseFlowProgress::whereIn('legal_case_id', $caseIds)
            ->where('status', 'completado')
            ->count();

        $pendingSteps = CaseFlowProgress::whereIn('legal_case_id', $caseIds)
            ->whereIn('status', ['pendiente', 'en_progreso'])
            ->count();

        $closedCases = $casesByStatus['cerrado'] ?? 0;

        $closedDurations = LegalCase::withoutGlobalScopes()
            ->where('firm_id', $firm->id)
            ->where('status', 'cerrado')
            ->whereNotNull('started_at')
            ->whereNotNull('closed_at')
            ->get(['started_at', 'closed_at'])
            ->map(fn (LegalCase $case): int => (int) $case->started_at->diffInDays($case->closed_at));

        $avgDaysPerCase = $closedDurations->isEmpty() ? 0 : (int) round($closedDurations->avg());

        // Actuaciones por tipo (top 10)
        $eventsByType = CaseEvent::whereIn('legal_case_id', $caseIds)
            ->selectRaw('title, count(*) as total')
            ->groupBy('title')
            ->orderByDesc('total')
            ->limit(10)
            ->pluck('total', 'title')
            ->toArray();

        // Actividad por mes (los últimos 6 meses, contando el actual). Se agrupa en PHP para que funcione igual en MySQL y en SQLite.
        $monthlyActivity = CaseEvent::whereIn('legal_case_id', $caseIds)
            ->where('event_date', '>=', now()->subMonthsNoOverflow(5)->startOfMonth())
            ->pluck('event_date')
            ->countBy(fn ($date): string => $date->format('Y-m'))
            ->sortKeys()
            ->toArray();

        return [
            'firm' => $firm,
            'generated_at' => now(),
            'total_cases' => $totalCases,
            'total_clients' => $totalClients,
            'total_users' => $totalUsers,
            'cases_by_status' => $casesByStatus,
            'cases_by_type' => $casesByType,
            'cases_by_priority' => $casesByPriority,
            'cases_by_lawyer' => $casesByLawyer,
            'recent_events' => $recentEvents,
            'completed_steps' => $completedSteps,
            'pending_steps' => $pendingSteps,
            'closed_cases' => $closedCases,
            'avg_days_per_case' => $avgDaysPerCase,
            'status_labels' => [
                'abierto' => 'Abierto',
                'en_progreso' => 'En progreso',
                'en_espera' => 'En espera',
                'cerrado' => 'Cerrado',
                'archivado' => 'Archivado',
            ],
            'priority_labels' => [
                'baja' => 'Baja',
                'media' => 'Media',
                'alta' => 'Alta',
                'urgente' => 'Urgente',
            ],
            'events_by_type' => $eventsByType,
            'monthly_activity' => $monthlyActivity,
        ];
    }
}
