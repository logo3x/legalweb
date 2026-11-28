<?php

namespace App\Services;

use App\Jobs\SyncCaseActuaciones;
use App\Models\CaseEvent;
use App\Models\Firm;
use App\Models\LegalCase;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Cuantos procesos vigila LegalWeb segun el plan de la firma.
 *
 * Al bajar de plan no se borra nada: los procesos activos que pasan el limite quedan
 * "sin vigilancia" (no se consultan en la Rama ni avisan) hasta que el abogado los elija
 * o mejore el plan. Si el abogado no elige, quedan vigilados los de termino mas cercano
 * y actuacion mas reciente. En el plan Gratuito solo se puede cambiar un proceso vigilado
 * por semana, para que no se roten los cupos y se vigilen todos por turnos.
 *
 * Con los usuarios pasa lo mismo: los que pasan el limite quedan en pausa y el
 * administrador sigue entrando.
 */
class CaseMonitoring
{
    /**
     * Dias entre cambios de proceso vigilado en el plan Gratuito.
     */
    public const FREE_SWAP_EVERY_DAYS = 7;

    private FirmPlan $limits;

    public function __construct(public Firm $firm)
    {
        $this->limits = $firm->planLimits();
    }

    public static function for(Firm $firm): self
    {
        return new self($firm);
    }

    /**
     * Procesos que se pueden vigilar a la vez (null = todos).
     */
    public function limit(): ?int
    {
        return $this->limits->maxActiveCases();
    }

    public function monitoredCount(): int
    {
        return $this->activeCases()->whereNull('monitoring_paused_at')->count();
    }

    public function pausedCount(): int
    {
        return $this->activeCases()->whereNotNull('monitoring_paused_at')->count();
    }

    /**
     * Ajusta los procesos vigilados y los usuarios activos al plan actual. Se llama cuando cambia
     * el plan, cuando un caso se cierra o se reabre y cada noche antes de consultar la Rama.
     *
     * @return array{paused: int, resumed: int}
     */
    public function rebalance(): array
    {
        // Casos cerrados o archivados no se vigilan de todos modos: se limpia la marca.
        LegalCase::withoutGlobalScopes()
            ->where('firm_id', $this->firm->getKey())
            ->whereNotNull('monitoring_paused_at')
            ->where(fn ($query) => $query->whereNotIn('status', FirmPlan::ACTIVE_STATUSES)->orWhere('is_demo', true))
            ->update(['monitoring_paused_at' => null]);

        $result = ['paused' => 0, 'resumed' => 0];
        $limit = $this->limit();
        $cases = $this->activeCases()->get(['id', 'monitoring_paused_at', 'updated_at']);
        $monitored = $cases->whereNull('monitoring_paused_at');
        $paused = $cases->whereNotNull('monitoring_paused_at');

        if ($limit === null) {
            $result['resumed'] = $this->resume($paused->pluck('id'));
        } elseif ($monitored->count() > $limit) {
            $toPause = $this->byPriority($monitored)->slice($limit)->pluck('id');
            $result['paused'] = $this->pause($toPause);
        } elseif ($monitored->count() < $limit && $paused->isNotEmpty()) {
            $toResume = $this->byPriority($paused)->take($limit - $monitored->count())->pluck('id');
            $result['resumed'] = $this->resume($toResume);
        }

        $this->rebalanceUsers();

        return $result;
    }

    /**
     * Vigilar $resume en lugar de $pause. Si todavia hay cupo, $pause puede ser null.
     *
     * @throws \DomainException con un mensaje para el abogado
     */
    public function swap(LegalCase $resume, ?LegalCase $pause = null): void
    {
        if ($resume->monitoring_paused_at === null) {
            throw new \DomainException('Ese proceso ya está vigilado.');
        }

        $limit = $this->limit();
        $hasRoom = $limit === null || $this->monitoredCount() < $limit;

        if (! $hasRoom && ! $pause) {
            throw new \DomainException('Su plan vigila '.$limit.' procesos. Elija cuál deja de vigilar.');
        }

        if (! $hasRoom && ! $this->canSwap()) {
            throw new \DomainException('En el plan Gratuito puede cambiar un proceso vigilado por semana. El próximo cambio queda disponible el '.$this->nextSwapAt()?->translatedFormat('j \\d\\e F').'.');
        }

        if ($pause && ($pause->firm_id !== $this->firm->getKey() || $pause->monitoring_paused_at !== null)) {
            throw new \DomainException('El proceso que quiere dejar de vigilar no está vigilado.');
        }

        if (! $hasRoom) {
            $pause->forceFill(['monitoring_paused_at' => now()])->saveQuietly();

            if ($this->limits->tier() === 'free') {
                $this->firm->forceFill(['monitoring_swapped_at' => now()])->saveQuietly();
            }
        }

        $resume->forceFill(['monitoring_paused_at' => null])->saveQuietly();

        if (filled($resume->external_case_number)) {
            SyncCaseActuaciones::dispatch($resume, 'automatico');
        }
    }

    /**
     * En el plan Gratuito, un cambio de proceso vigilado por semana; en los demas, sin restriccion.
     */
    public function canSwap(): bool
    {
        return $this->nextSwapAt() === null || now()->gte($this->nextSwapAt());
    }

    public function nextSwapAt(): ?Carbon
    {
        if ($this->limits->tier() !== 'free' || ! $this->firm->monitoring_swapped_at) {
            return null;
        }

        return Carbon::parse($this->firm->monitoring_swapped_at)->addDays(self::FREE_SWAP_EVERY_DAYS);
    }

    /**
     * Plan que conviene segun cuantos procesos activos tiene la firma (para los avisos).
     */
    public function recommendedPlanName(): string
    {
        $active = $this->limits->activeCasesCount();

        return match (true) {
            $active <= 3 => 'Gratuito',
            $active <= 20 => 'Básico',
            $active <= 80 => 'Individual',
            default => 'Profesional',
        };
    }

    /**
     * @return Builder<LegalCase>
     */
    private function activeCases()
    {
        return LegalCase::withoutGlobalScopes()
            ->where('firm_id', $this->firm->getKey())
            ->whereNull('deleted_at')
            ->where('is_demo', false)
            ->whereIn('status', FirmPlan::ACTIVE_STATUSES);
    }

    /**
     * Primero los de termino pendiente mas cercano, luego los de actuacion mas reciente.
     *
     * @param  Collection<int, LegalCase>  $cases
     * @return Collection<int, LegalCase>
     */
    private function byPriority(Collection $cases): Collection
    {
        $ids = $cases->pluck('id');

        $nextDue = Reminder::whereIn('legal_case_id', $ids)
            ->where('is_completed', false)
            ->where('due_date', '>=', now()->startOfDay())
            ->selectRaw('legal_case_id, MIN(due_date) as next_due')
            ->groupBy('legal_case_id')
            ->pluck('next_due', 'legal_case_id');

        $lastEvent = CaseEvent::whereIn('legal_case_id', $ids)
            ->selectRaw('legal_case_id, MAX(event_date) as last_event')
            ->groupBy('legal_case_id')
            ->pluck('last_event', 'legal_case_id');

        return $cases->sort(function (LegalCase $a, LegalCase $b) use ($nextDue, $lastEvent): int {
            $dueA = $nextDue[$a->id] ?? null;
            $dueB = $nextDue[$b->id] ?? null;

            if ($dueA !== $dueB) {
                return $dueA === null ? 1 : ($dueB === null ? -1 : strcmp((string) $dueA, (string) $dueB));
            }

            // Con actuaciones antes que sin ellas; entre iguales, el modificado mas recientemente.
            $byEvent = strcmp((string) ($lastEvent[$b->id] ?? ''), (string) ($lastEvent[$a->id] ?? ''));

            return $byEvent !== 0 ? $byEvent : strcmp((string) $b->updated_at, (string) $a->updated_at);
        })->values();
    }

    /**
     * @param  Collection<int, int>  $ids
     */
    private function pause(Collection $ids): int
    {
        return $ids->isEmpty() ? 0 : LegalCase::withoutGlobalScopes()->whereIn('id', $ids)->update(['monitoring_paused_at' => now()]);
    }

    /**
     * Al volver a vigilarse (por ejemplo, en cuanto se confirma el pago de un plan mayor) se consultan
     * de inmediato en la Rama o SAMAI para ponerlos al dia con lo que paso mientras estaban sin vigilancia.
     *
     * @param  Collection<int, int>  $ids
     */
    private function resume(Collection $ids): int
    {
        if ($ids->isEmpty()) {
            return 0;
        }

        $resumed = LegalCase::withoutGlobalScopes()->whereIn('id', $ids)->update(['monitoring_paused_at' => null]);

        LegalCase::withoutGlobalScopes()
            ->whereIn('id', $ids)
            ->whereNotNull('external_case_number')
            ->where('external_case_number', '!=', '')
            ->get()
            ->values()
            // Cinco segundos entre consultas para no saturar la Rama.
            ->each(fn (LegalCase $case, int $index) => SyncCaseActuaciones::dispatch($case, 'automatico')->delay(now()->addSeconds($index * 5)));

        return $resumed;
    }

    /**
     * Usuarios que pasan el limite del plan: en pausa, conservando primero a los administradores.
     */
    private function rebalanceUsers(): void
    {
        $max = $this->limits->maxUsers();
        $users = User::where('firm_id', $this->firm->getKey())
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get(['id', 'access_paused_at']);

        $keep = $max === null ? $users : $users->take($max);
        $pause = $max === null ? collect() : $users->slice($max);

        User::whereIn('id', $keep->whereNotNull('access_paused_at')->pluck('id'))->update(['access_paused_at' => null]);
        User::whereIn('id', $pause->whereNull('access_paused_at')->pluck('id'))->update(['access_paused_at' => now()]);
    }
}
