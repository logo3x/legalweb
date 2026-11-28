<?php

namespace App\Services;

use App\Models\CaseFlow;
use App\Models\CaseFlowProgress;
use App\Models\LegalCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Asigna un flujo procesal a un caso (sus etapas) y sugiere el flujo mas parecido a la clase
 * de proceso que trae la Rama Judicial al importar ("VERBALES SUMARIOS" -> Proceso Verbal Sumario).
 */
class CaseFlowAssigner
{
    /**
     * Palabras que no ayudan a distinguir un flujo de otro.
     *
     * @var list<string>
     */
    private const STOP_WORDS = ['proceso', 'procesos', 'de', 'del', 'la', 'el', 'los', 'las', 'y', 'e', 'en', 'por', 'a'];

    /**
     * Reemplaza las etapas del caso por las del flujo. Las etapas anteriores a $currentStepId
     * quedan como completadas (para casos importados que ya van avanzados); el resto, pendientes.
     */
    public function apply(LegalCase $case, CaseFlow $flow, ?int $currentStepId = null): void
    {
        DB::transaction(function () use ($case, $flow, $currentStepId): void {
            if ($case->case_flow_id !== $flow->id) {
                $case->forceFill(['case_flow_id' => $flow->id])->saveQuietly();
            }

            $case->flowProgress()->delete();

            $steps = $flow->steps()->get();
            $currentOrder = $currentStepId ? $steps->firstWhere('id', $currentStepId)?->order : null;

            foreach ($steps as $step) {
                $isDone = $currentOrder !== null && $step->order < $currentOrder;

                CaseFlowProgress::create([
                    'legal_case_id' => $case->id,
                    'flow_step_id' => $step->id,
                    'status' => $isDone ? 'completado' : 'pendiente',
                    'completed_at' => $isDone ? now() : null,
                    'completed_by' => $isDone ? auth()->id() : null,
                    'notes' => $isDone ? 'Marcada como cumplida al asignar el flujo.' : null,
                ]);
            }
        });
    }

    /**
     * Flujo activo cuyo nombre comparte mas palabras con la clase de proceso del caso, o null
     * si ninguno coincide al menos en dos palabras (o en la unica que tenga).
     */
    public function suggestFor(LegalCase $case): ?CaseFlow
    {
        $clase = (string) (($case->tyba_data['clase_proceso'] ?? null) ?: '');

        if ($clase === '') {
            return null;
        }

        $wanted = $this->keywords($clase);

        if ($wanted === []) {
            return null;
        }

        $best = null;
        $bestScore = 0;

        foreach (CaseFlow::query()->where('is_active', true)->get() as $flow) {
            $flowWords = $this->keywords($flow->name);
            $score = count(array_intersect($wanted, $flowWords));
            $needed = min(2, count($wanted));

            // A igual puntaje gana el flujo con menos palabras de sobra (el mas especifico).
            if ($score >= $needed && ($score > $bestScore || ($score === $bestScore && $best && count($flowWords) < count($this->keywords($best->name))))) {
                $best = $flow;
                $bestScore = $score;
            }
        }

        return $best;
    }

    /**
     * Palabras significativas en minuscula, sin tildes y en singular simple.
     *
     * @return list<string>
     */
    private function keywords(string $text): array
    {
        $words = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($text)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $words = array_map(function (string $word): string {
            if (strlen($word) > 4 && str_ends_with($word, 'es') && ! str_ends_with($word, 'ses')) {
                return substr($word, 0, -2);
            }

            return strlen($word) > 3 && str_ends_with($word, 's') ? substr($word, 0, -1) : $word;
        }, $words);

        return array_values(array_unique(array_diff($words, self::STOP_WORDS)));
    }
}
