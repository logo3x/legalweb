<?php

namespace App\Filament\Resources\CaseFlows\Pages;

use App\Filament\Resources\CaseFlows\CaseFlowResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCaseFlow extends ViewRecord
{
    protected static string $resource = CaseFlowResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
