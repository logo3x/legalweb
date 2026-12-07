<?php

namespace App\Filament\Resources\LegalCases\Pages;

use App\Filament\Pages\UpgradePlan;
use App\Filament\Resources\LegalCases\LegalCaseResource;
use App\Services\CaseFlowAssigner;
use App\Services\FirmPlan;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateLegalCase extends CreateRecord
{
    protected static string $resource = LegalCaseResource::class;

    public function getTitle(): string
    {
        return 'Crear caso';
    }

    public function mount(): void
    {
        $firm = auth()->user()->firm;

        if ($firm && ! $firm->planLimits()->canAddActiveCase()) {
            Notification::make()
                ->title('Alcanzó el límite de casos activos')
                ->body(FirmPlan::upgradeMessage('El plan '.$firm->planLimits()->label().' permite '.$firm->planLimits()->maxActiveCases().' casos activos. Puede cerrar o archivar un caso, o'))
                ->warning()
                ->persistent()
                ->send();

            $this->redirect(UpgradePlan::getUrl());

            return;
        }

        parent::mount();
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['firm_id'] = auth()->user()->firm_id;

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->generateFlowProgress();
    }

    private function generateFlowProgress(): void
    {
        if ($this->record->caseFlow) {
            app(CaseFlowAssigner::class)->apply($this->record, $this->record->caseFlow);
        }
    }
}
