<?php

namespace App\Jobs;

use App\Models\LegalCase;
use App\Services\CaseSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncCaseActuaciones implements ShouldQueue
{
    use Queueable;

    public int $timeout = 60;

    public int $tries = 2;

    public function __construct(
        public LegalCase $case,
        public string $origen = 'automatico',
    ) {}

    public function handle(CaseSyncService $sync): void
    {
        // Sin radicado, o fuera del cupo del plan desde que se encolo: no se consulta.
        if (! $this->case->external_case_number || ! ($this->case->fresh()?->isMonitored() ?? false)) {
            return;
        }

        $sync->sync($this->case, $this->origen);
    }
}
